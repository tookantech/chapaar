<?php

namespace TookanTech\Chapaar;

use TookanTech\Chapaar\Contracts\DriverMessage;

class SmsChannel
{
    public function __construct(protected ?Chapaar $chapaar = null)
    {
        $this->chapaar ??= new Chapaar;
    }

    public function send(mixed $notifiable, mixed $notification): mixed
    {
        /** @var DriverMessage $message */
        $message = $notification->toSms($notifiable);

        $recipient = $message->getTo() ?: $notifiable->routeNotificationFor('sms', $notification);
        $message->setTo($recipient);

        $template = $message->getTemplate();

        if (! $recipient || ! ($message->getFrom() || $template)) {
            return 0;
        }

        if ($template) {
            return $this->chapaar->verify($message);
        }

        return $this->chapaar->send($message);
    }
}
