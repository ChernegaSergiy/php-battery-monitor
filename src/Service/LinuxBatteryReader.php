<?php

declare(strict_types=1);

namespace ChernegaSergiy\BatteryBot\Service;

use ChernegaSergiy\BatteryBot\Dto\BatteryStatus;
use ChernegaSergiy\BatteryBot\Exception\BatteryReadException;

class LinuxBatteryReader implements BatteryReaderInterface
{
    private const BATTERY_PATH = '/sys/class/power_supply/';
    
    private const PARAMS = [
        'percentage' => 'capacity',
        'status' => 'status',
        'plugged' => 'capacity_level',
        'health' => 'cycle_count',
        'current' => 'power_now',
    ];

    public function read(): BatteryStatus
    {
        $batteryPath = $this->findBatteryPath();
        if ($batteryPath === null) {
            throw new BatteryReadException('No battery found in ' . self::BATTERY_PATH);
        }

        $data = [];

        foreach (self::PARAMS as $key => $param) {
            try {
                $data[$key] = $this->readParameter($batteryPath, $param);
            } catch (BatteryReadException $e) {
                $data[$key] = $this->getDefaultValue($key);
            }
        }

        $data['temperature'] = $this->readTemperature($batteryPath);

        return new BatteryStatus(
            $data['percentage'],
            $data['status'],
            (float) $data['temperature'],
            $data['plugged'],
            $data['health'],
            $data['current']
        );
    }

    private function findBatteryPath(): ?string
    {
        $dirs = glob(self::BATTERY_PATH . '*');
        foreach ($dirs as $dir) {
            if (file_exists($dir . '/capacity') || file_exists($dir . '/charge_now')) {
                return $dir . '/';
            }
        }
        return null;
    }

    private function readParameter(string $batteryPath, string $param): string
    {
        $path = $batteryPath . $param;

        if (!file_exists($path) || !is_readable($path)) {
            throw new BatteryReadException("Unable to read {$param} from {$path}");
        }

        $content = @file_get_contents($path);
        if ($content === false) {
            throw new BatteryReadException("Failed to read content from {$path}");
        }

        return trim($content);
    }

    private function readTemperature(string $batteryPath): string
    {
        $hwmonDirs = glob($batteryPath . 'hwmon*/temp*_input');
        if (!empty($hwmonDirs) && file_exists($hwmonDirs[0])) {
            $temp = @file_get_contents($hwmonDirs[0]);
            if ($temp !== false) {
                return (string) ((int) trim($temp) / 1000);
            }
        }

        $tempFile = $batteryPath . 'temp';
        if (file_exists($tempFile)) {
            $temp = @file_get_contents($tempFile);
            if ($temp !== false) {
                return (string) ((int) trim($temp) / 10);
            }
        }

        return '0';
    }

    private function getDefaultValue(string $key): string
    {
        return match ($key) {
            'percentage' => 'Unknown',
            'temperature' => '0',
            default => 'N/A',
        };
    }
}
