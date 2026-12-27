<?php

namespace TookanTech\Chapaar;

use InvalidArgumentException;
use TookanTech\Chapaar\Contracts\DriverMessage;
use TookanTech\Chapaar\Enums\Drivers;

class SmsMessage
{
    public function driver(?Drivers $driver = null): DriverMessage
    {
        $resolved = $driver ?? Drivers::tryFrom((string) config('chapaar.default'));

        if (! $resolved instanceof Drivers) {
            throw new InvalidArgumentException('Invalid or unconfigured SMS driver.');
        }

        $messageClass = $resolved->message();

        return new $messageClass;
    }
}
