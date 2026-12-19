<?php

declare(strict_types=1);

namespace ChernegaSergiy\BatteryBot;

use ChernegaSergiy\BatteryBot\Config\Configuration;
use ChernegaSergiy\BatteryBot\Exception\BatteryReadException;
use ChernegaSergiy\BatteryBot\Logger\LoggerInterface;
use ChernegaSergiy\BatteryBot\Service\BatteryReaderInterface;
use ChernegaSergiy\BatteryBot\Service\BatteryReaderFactory;
use ChernegaSergiy\BatteryBot\Service\MessageFormatter;
use ChernegaSergiy\BatteryBot\Service\TelegramClient;

class Application
{
    private Configuration $config;
    private LoggerInterface $logger;
    private BatteryReaderInterface $batteryReader;
    private TelegramClient $telegram;
    private MessageFormatter $formatter;

    private int $lastHourlyUpdate = -1;
    private int $lastUpdateId = 0;
    private int $lastHourlyCheckTime = 0;
    private int $lastUpdateCheckTime = 0;

    public function __construct(Configuration $config, LoggerInterface $logger)
    {
        $this->config = $config;
        $this->logger = $logger;
        
        $this->batteryReader = BatteryReaderFactory::create();
        $this->formatter = new MessageFormatter();
        
        $this->telegram = new TelegramClient(
            $config->get('telegram.token'),
            $config->get('telegram.chat_id'),
            $logger,
            $config->get('retry.max_attempts'),
            $config->get('retry.delay')
        );
    }

    public function run(): void
    {
        $this->logger->info('Battery monitoring started');
        $this->sendInitialStatus();

        while (true) {
            try {
                $this->processUpdates();
                $this->checkHourlyUpdate();
                usleep(100000); // 100ms
            } catch (\Throwable $e) {
                $this->logger->error('Error in main loop', [
                    'message' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
                sleep(30);
            }
        }
    }

    private function sendInitialStatus(): void
    {
        $this->sendScheduledStatus('Initial battery status');
    }

    private function sendScheduledStatus(string $report): void
    {
        $keyboard = [
            'inline_keyboard' => [[
                ['text' => '🔄 Refresh Data', 'callback_data' => 'refresh_battery']
            ]]
        ];

        try {
            try {
                $battery = $this->batteryReader->read();
            } catch (BatteryReadException $e) {
                $this->logger->error("$report unavailable", ['error' => $e->getMessage()]);
                $warning = '⚠️ Could not read the battery status. Tap Refresh Data to retry.';
                if (!$this->telegram->sendMessage($warning, $keyboard)) {
                    $this->logger->error('Failed to send battery read warning');
                }
                return;
            }

            $message = $this->formatter->formatBatteryStatus($battery);
            if (!$this->telegram->sendMessage($message, $keyboard)) {
                $this->logger->error("$report delivery failed");
            } else {
                $this->logger->info("$report sent");
            }
            $this->handleCriticalBattery($battery);
        } catch (\Throwable $e) {
            $this->logger->error("$report failed", ['error' => $e->getMessage()]);
        }
    }

    private function processUpdates(): void
    {
        $currentTime = time();
        
        if ($currentTime - $this->lastUpdateCheckTime < 1) {
            return;
        }

        $this->lastUpdateCheckTime = $currentTime;
        $updates = $this->telegram->getUpdates($this->lastUpdateId + 1, 1);

        if ($updates === null) {
            return;
        }

        foreach ($updates as $update) {
            $this->lastUpdateId = $update['update_id'];
            
            if (isset($update['callback_query']['data']) 
                && $update['callback_query']['data'] === 'refresh_battery'
            ) {
                $this->handleRefreshRequest($update['callback_query']['id']);
            }
        }
    }

    private function handleRefreshRequest(string $callbackId): void
    {
        try {
            $battery = $this->batteryReader->read();
            $message = $this->formatter->formatBatteryStatus($battery);
            
            $this->telegram->answerCallbackQuery($callbackId, 'Processing...');
            $this->telegram->sendMessage($message, [
                'inline_keyboard' => [[
                    ['text' => '🔄 Refresh Data', 'callback_data' => 'refresh_battery']
                ]]
            ]);
            
            $this->handleCriticalBattery($battery);
            $this->logger->info('Battery status refreshed');
        } catch (\Throwable $e) {
            $this->telegram->answerCallbackQuery($callbackId, 'Error!');
            $this->logger->error('Refresh failed', ['error' => $e->getMessage()]);
        }
    }

    private function checkHourlyUpdate(): void
    {
        $currentTime = time();
        $currentHour = (int) date('H');
        $currentMinute = (int) date('i');
        $sendMinute = $this->config->get('monitoring.send_minute');

        if ($currentMinute === $sendMinute 
            && $this->lastHourlyUpdate !== $currentHour
            && $currentTime - $this->lastHourlyCheckTime >= 55
        ) {
            $this->lastHourlyCheckTime = $currentTime;
            $this->sendScheduledStatus("Hourly update for hour $currentHour");
            $this->lastHourlyUpdate = $currentHour;
        }
    }

    private function handleCriticalBattery($battery): void
    {
        $threshold = $this->config->get('monitoring.critical_threshold');
        
        if ($battery->isCritical($threshold)) {
            $message = $this->formatter->formatCriticalWarning($battery);
            $this->telegram->sendMessage($message);
            $this->logger->warning('Critical battery level', [
                'percentage' => $battery->percentage
            ]);
        }
    }
}
