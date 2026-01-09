<?php

declare(strict_types=1);

namespace ChernegaSergiy\BatteryBot\Service;

use ChernegaSergiy\BatteryBot\Dto\BatteryStatus;
use ChernegaSergiy\BatteryBot\Exception\BatteryReadException;

class TermuxBatteryReader implements BatteryReaderInterface
{
    private const COMMAND = 'termux-battery-status';

    public function read(): BatteryStatus
    {
        $json = shell_exec(self::COMMAND);
        
        if ($json === null) {
            throw new BatteryReadException('Failed to execute ' . self::COMMAND);
        }

        $data = json_decode($json, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new BatteryReadException('Invalid JSON response from ' . self::COMMAND);
        }

        return new BatteryStatus(
            (string) ($data['percentage'] ?? 'Unknown'),
            (string) ($data['status'] ?? 'Unknown'),
            (float) ($data['temperature'] ?? 0),
            (string) ($data['plugged'] ?? 'N/A'),
            (string) ($data['health'] ?? 'N/A'),
            (string) ($data['current'] ?? 'N/A')
        );
    }

    public static function isAvailable(): bool
    {
        $output = @shell_exec('which ' . self::COMMAND);
        return !empty($output) && strpos($output, self::COMMAND) !== false;
    }
}
