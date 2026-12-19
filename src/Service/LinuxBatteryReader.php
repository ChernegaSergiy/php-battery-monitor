<?php

declare(strict_types=1);

namespace ChernegaSergiy\BatteryBot\Service;

use ChernegaSergiy\BatteryBot\Dto\BatteryStatus;
use ChernegaSergiy\BatteryBot\Exception\BatteryReadException;

class LinuxBatteryReader implements BatteryReaderInterface
{
    public function __construct(private readonly string $root = '/sys/class/power_supply')
    {
    }

    public function read(): BatteryStatus
    {
        $battery = null;
        $plugged = 'Unknown';

        foreach (glob($this->root . '/*', GLOB_ONLYDIR) ?: [] as $dir) {
            if ($this->value("$dir/scope") === 'Device') {
                continue;
            }

            $type = $this->value("$dir/type");
            if ($type === 'Battery') {
                if ($this->value("$dir/present") !== '0') {
                    $battery ??= $dir;
                }
                continue;
            }

            $online = $this->value("$dir/online");
            if ($online === '1') {
                $plugged = match (true) {
                    $type === 'Mains' || $plugged === 'AC' => 'AC',
                    str_starts_with($type ?? '', 'USB') || $plugged === 'USB' => 'USB',
                    $type === 'Wireless' || $plugged === 'Wireless' => 'Wireless',
                    default => $plugged === 'Unknown' || $plugged === 'N/A' ? 'Connected' : $plugged,
                };
            } elseif ($online === '0' && $plugged === 'Unknown') {
                $plugged = 'N/A';
            }
        }

        if ($battery === null) {
            throw new BatteryReadException("No system battery found in {$this->root}");
        }

        return new BatteryStatus(
            $this->percentage($battery),
            $this->value("$battery/status") ?? 'Unknown',
            $this->temperature($battery),
            $plugged,
            $this->value("$battery/health") ?? 'Unknown',
            $this->value("$battery/current_now") ?? 'N/A'
        );
    }

    private function value(string $path): ?string
    {
        $value = trim((string) @file_get_contents($path));
        return $value === '' ? null : $value;
    }

    private function percentage(string $dir): string
    {
        $capacity = $this->value("$dir/capacity");
        if (is_numeric($capacity) && $capacity >= 0 && $capacity <= 100) {
            return $capacity;
        }

        foreach (['energy', 'charge'] as $unit) {
            $now = $this->value("$dir/{$unit}_now");
            $full = $this->value("$dir/{$unit}_full");
            if (is_numeric($now) && $now >= 0 && is_numeric($full) && $full > 0) {
                return (string) min(100, round(100 * $now / $full));
            }
        }

        return 'Unknown';
    }

    private function temperature(string $dir): ?float
    {
        $temp = $this->value("$dir/temp");
        if (is_numeric($temp)) {
            return $temp / 10;
        }

        foreach (["$dir/hwmon/hwmon*", "$dir/hwmon*"] as $pattern) {
            foreach (glob("$pattern/temp*_input") ?: [] as $file) {
                $temp = $this->value($file);
                if (is_numeric($temp)) {
                    return $temp / 1000;
                }
            }
        }

        return null;
    }
}
