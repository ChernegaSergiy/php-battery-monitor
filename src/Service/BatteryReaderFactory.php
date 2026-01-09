<?php

declare(strict_types=1);

namespace ChernegaSergiy\BatteryBot\Service;

class BatteryReaderFactory
{
    public static function create(): BatteryReaderInterface
    {
        if (self::isTermux()) {
            return new TermuxBatteryReader();
        }

        return new LinuxBatteryReader();
    }

    private static function isTermux(): bool
    {
        if (PHP_OS_FAMILY !== 'Linux') {
            return false;
        }

        if (TermuxBatteryReader::isAvailable()) {
            return true;
        }

        $prefix = getenv('PREFIX');
        $termuxVersion = getenv('TERMUX_VERSION');

        return $prefix !== false && str_contains($prefix, 'data/data/com.termux')
            || $termuxVersion !== false;
    }
}
