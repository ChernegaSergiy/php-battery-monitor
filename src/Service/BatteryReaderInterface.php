<?php

declare(strict_types=1);

namespace ChernegaSergiy\BatteryBot\Service;

use ChernegaSergiy\BatteryBot\Dto\BatteryStatus;
use ChernegaSergiy\BatteryBot\Exception\BatteryReadException;

interface BatteryReaderInterface
{
    /** @throws BatteryReadException */
    public function read(): BatteryStatus;
}
