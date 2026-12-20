<?php

namespace TookanTech\Chapaar\Enums;

use TookanTech\Chapaar\Drivers\Farapayamak\FarapayamakConnector;
use TookanTech\Chapaar\Drivers\Farapayamak\FarapayamakMessage;
use TookanTech\Chapaar\Drivers\Farazsms\FarazsmsConnector;
use TookanTech\Chapaar\Drivers\Farazsms\FarazsmsMessage;
use TookanTech\Chapaar\Drivers\Ghasedak\GhasedakConnector;
use TookanTech\Chapaar\Drivers\Ghasedak\GhasedakMessage;
use TookanTech\Chapaar\Drivers\Kavenegar\KavenegarConnector;
use TookanTech\Chapaar\Drivers\Kavenegar\KavenegarMessage;
use TookanTech\Chapaar\Drivers\SmsIr\SmsIrConnector;
use TookanTech\Chapaar\Drivers\SmsIr\SmsIrMessage;

enum Drivers: string
{
    case KAVENEGAR = 'kavenegar';
    case SMSIR = 'smsir';
    case GHASEDAK = 'ghasedak';
    case FARAPAYAMAK = 'farapayamak';
    case FARAZSMS = 'farazsms';

    public function connector(): string
    {
        return match ($this) {
            self::KAVENEGAR => KavenegarConnector::class,
            self::SMSIR => SmsIrConnector::class,
            self::GHASEDAK => GhasedakConnector::class,
            self::FARAPAYAMAK => FarapayamakConnector::class,
            self::FARAZSMS => FarazsmsConnector::class,

        };
    }

    public function message(): string
    {
        return match ($this) {
            self::KAVENEGAR => KavenegarMessage::class,
            self::SMSIR => SmsIrMessage::class,
            self::GHASEDAK => GhasedakMessage::class,
            self::FARAPAYAMAK => FarapayamakMessage::class,
            self::FARAZSMS => FarazsmsMessage::class,
        };
    }
}
