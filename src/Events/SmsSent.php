<?php

namespace TookanTech\Chapaar\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use TookanTech\Chapaar\Contracts\DriverMessage;

class SmsSent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * @param  array<int|string, mixed>|null  $response
     */
    public function __construct(
        public readonly DriverMessage $message,
        public readonly ?int $status,
        public readonly bool $isSuccess,
        public readonly ?array $response = null,
    ) {}
}
