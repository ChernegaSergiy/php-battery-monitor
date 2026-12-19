<?php

declare(strict_types=1);

use ChernegaSergiy\BatteryBot\Service\BatteryReaderFactory;
use ChernegaSergiy\BatteryBot\Service\MessageFormatter;

require __DIR__ . '/vendor/autoload.php';

try {
    $reader = BatteryReaderFactory::create();
    echo (new MessageFormatter())->formatBatteryStatus($reader->read());
} catch (Throwable $e) {
    fwrite(STDERR, "Error: {$e->getMessage()}\n");
    exit(1);
}
