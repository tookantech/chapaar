<?php

namespace TookanTech\Chapaar\Enums;

enum LogLevel: string
{
    case All = 'all';
    case Success = 'success';
    case Failed = 'failed';

    public function shouldLog(bool $isSuccess): bool
    {
        return match ($this) {
            self::All => true,
            self::Success => $isSuccess,
            self::Failed => ! $isSuccess,
        };
    }
}
