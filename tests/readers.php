<?php

declare(strict_types=1);

use ChernegaSergiy\BatteryBot\Exception\BatteryReadException;
use ChernegaSergiy\BatteryBot\Service\BatteryReaderFactory;
use ChernegaSergiy\BatteryBot\Service\LinuxBatteryReader;
use ChernegaSergiy\BatteryBot\Service\MessageFormatter;
use ChernegaSergiy\BatteryBot\Service\TermuxBatteryReader;

require dirname(__DIR__) . '/vendor/autoload.php';

function check(bool $result, string $scenario): void
{
    if (!$result) {
        throw new RuntimeException($scenario);
    }
}

function expectFailure(callable $read): void
{
    try {
        $read();
    } catch (BatteryReadException) {
        return;
    }

    throw new RuntimeException('Expected a battery read failure');
}

$root = sys_get_temp_dir() . '/battery-' . bin2hex(random_bytes(8));
mkdir($root, 0700);
try {
    putenv("PATH=$root");
    putenv('PREFIX');
    putenv('TERMUX_VERSION');
    check(BatteryReaderFactory::create() instanceof LinuxBatteryReader, 'Linux detection');
    $linux = new LinuxBatteryReader($root);
    expectFailure($linux->read(...));
    foreach (['AC', 'BAT0', 'BAT1'] as $name) {
        mkdir("$root/$name");
    }
    file_put_contents("$root/AC/type", "Mains\n");
    file_put_contents("$root/AC/online", '1');
    file_put_contents("$root/BAT0/type", 'Battery');
    file_put_contents("$root/BAT0/scope", 'Device');
    file_put_contents("$root/BAT1/type", 'Battery');
    file_put_contents("$root/BAT1/power_now", '9000000');
    file_put_contents("$root/BAT1/cycle_count", '321');
    $status = $linux->read();
    check(!$status->isCritical(15) && $status->temperature === null, 'Absent sensors');
    check($status->current === 'N/A' && $status->health === 'Unknown', 'Unrelated sensors');
    $formatter = new MessageFormatter();
    check(str_contains($formatter->formatBatteryStatus($status), 'Temperature: Unknown'), 'Missing units');

    file_put_contents("$root/BAT1/energy_now", '1');
    file_put_contents("$root/BAT1/energy_full", '4');
    file_put_contents("$root/BAT1/temp", '315');
    file_put_contents("$root/BAT1/current_now", '-73000');
    $status = $linux->read();
    check($status->percentage === '25' && $status->plugged === 'AC', 'Energy ratio and charger');
    check($status->temperature === 31.5 && $status->current === '-73000', 'Linux units');

    putenv('PREFIX=/data/data/com.termux/files/usr');
    check(BatteryReaderFactory::create() instanceof TermuxBatteryReader, 'Termux detection through PREFIX');
    putenv('PREFIX');

    putenv('TERMUX_VERSION=1');
    $termux = BatteryReaderFactory::create();
    check($termux instanceof TermuxBatteryReader, 'Termux without client');
    expectFailure($termux->read(...));
    putenv('TERMUX_VERSION');
    $command = "$root/termux-battery-status";
    file_put_contents($command, "#!/bin/sh\necho '{\"percentage\":0,\"status\":\"NOT_CHARGING\","
        . "\"plugged\":\"PLUGGED_USB\",\"health\":\"GOOD\",\"temperature\":0,\"current\":0}'\n");
    chmod($command, 0700);
    check(BatteryReaderFactory::create() instanceof TermuxBatteryReader, 'Termux client detection');
    $status = $termux->read();
    check($status->isCritical(15) && $status->temperature === 0.0 && $status->current === '0', 'Zero values');
    check($status->plugged === 'USB' && $status->status === 'Not charging' && $status->health === 'Good', 'Labels');
    foreach (['echo invalid', 'echo {}', 'echo \'{"percentage":101}\'', 'echo \'{"percentage":80}\'; exit 1'] as $body) {
        file_put_contents($command, "#!/bin/sh\n$body\n");
        expectFailure($termux->read(...));
    }
    echo "Battery reader checks passed\n";
} finally {
    foreach (glob("$root/*") as $path) {
        if (is_dir($path)) {
            array_map('unlink', glob("$path/*"));
            rmdir($path);
        } else {
            unlink($path);
        }
    }
    rmdir($root);
}
