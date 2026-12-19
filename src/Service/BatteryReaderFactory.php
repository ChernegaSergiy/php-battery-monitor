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
        return (string) getenv('TERMUX_VERSION') !== ''
            || str_contains((string) getenv('PREFIX'), '/com.termux/')
            || TermuxBatteryReader::isAvailable();
    }
}
