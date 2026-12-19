<?php

declare(strict_types=1);

namespace ChernegaSergiy\BatteryBot\Service;

use ChernegaSergiy\BatteryBot\Dto\BatteryStatus;

class MessageFormatter
{
    private const PLUGGED_MAP = [
        'AC' => 'Connected to charger',
        'Connected' => 'Connected',
        'USB' => 'Connected via USB',
        'Dock' => 'Connected via dock',
        'Wireless' => 'Wireless charging',
        'Fast' => 'Fast charging',
        'N/A' => 'Not connected',
    ];

    private const STATUS_MAP = [
        'Charging' => 'Charging',
        'Discharging' => 'Discharging',
        'Full' => 'Full',
        'Not charging' => 'Not charging',
    ];

    private const HEALTH_MAP = [
        'Good' => 'Good condition',
        'Overheat' => 'Overheating',
        'Dead' => 'Battery dead',
        'Cold' => 'Cold',
        'Over voltage' => 'Overvoltage',
        'Unspecified failure' => 'Unspecified failure',
        'Unspecified' => 'Unspecified',
    ];

    public function formatBatteryStatus(BatteryStatus $battery): string
    {
        $charge = is_numeric($battery->percentage) ? $battery->percentage . '%' : 'Unknown';
        $temperature = $battery->temperature === null ? 'Unknown' : round($battery->temperature, 1) . '°C';
        $current = is_numeric($battery->current) ? $battery->current . ' µA' : 'Unknown';

        return "🔋 Battery Status:\n" .
            "• Charge Level: {$charge}\n" .
            '• Charging State: ' . $this->getPluggedStatus($battery->plugged) . "\n" .
            '• Status: ' . $this->getBatteryStatus($battery->status) . "\n" .
            "• Temperature: {$temperature}\n" .
            '• Health: ' . $this->getHealthStatus($battery->health) . "\n" .
            "• Current: {$current}\n";
    }

    public function formatCriticalWarning(BatteryStatus $battery): string
    {
        return "⚠️ <b>Critical Battery Warning</b> ⚠️\n" .
            "Battery level is critically low at {$battery->percentage}%.\n" .
            'Please connect the charger immediately!';
    }

    private function getPluggedStatus(string $plugged): string
    {
        return self::PLUGGED_MAP[$plugged] ?? 'Unknown';
    }

    private function getBatteryStatus(string $status): string
    {
        return self::STATUS_MAP[$status] ?? 'Unknown';
    }

    private function getHealthStatus(string $health): string
    {
        return self::HEALTH_MAP[$health] ?? 'Unknown';
    }
}
