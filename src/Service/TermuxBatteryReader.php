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
        $command = self::commandPath();
        if ($command === null) {
            throw new BatteryReadException('Install the termux-api package to use ' . self::COMMAND);
        }
        if (!function_exists('exec')) {
            throw new BatteryReadException('Termux battery monitoring requires PHP exec()');
        }

        exec(escapeshellarg($command), $output, $code);
        if ($code !== 0) {
            throw new BatteryReadException(self::COMMAND . " failed with exit code $code");
        }

        $data = json_decode(implode("\n", $output));
        $percentage = $data->percentage ?? null;
        if (!is_int($percentage) || $percentage < 0 || $percentage > 100 || isset($data->error)) {
            throw new BatteryReadException('Invalid battery response from ' . self::COMMAND);
        }

        return new BatteryStatus(
            (string) $percentage,
            self::label($data->status ?? null),
            is_numeric($data->temperature ?? null) ? (float) $data->temperature : null,
            match ($data->plugged ?? null) {
                'PLUGGED_AC' => 'AC',
                'PLUGGED_USB' => 'USB',
                'PLUGGED_WIRELESS' => 'Wireless',
                'PLUGGED_DOCK' => 'Dock',
                'UNPLUGGED' => 'N/A',
                default => 'Unknown',
            },
            self::label($data->health ?? null),
            is_numeric($data->current ?? null) ? (string) $data->current : 'N/A'
        );
    }

    private static function label(mixed $value): string
    {
        return is_string($value) ? ucfirst(strtolower(str_replace('_', ' ', $value))) : 'Unknown';
    }

    public static function isAvailable(): bool
    {
        return self::commandPath() !== null;
    }

    private static function commandPath(): ?string
    {
        foreach (explode(PATH_SEPARATOR, (string) getenv('PATH')) as $dir) {
            $path = $dir . '/' . self::COMMAND;
            if ($dir !== '' && is_file($path) && is_executable($path)) {
                return $path;
            }
        }

        return null;
    }
}
