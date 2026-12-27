<?php

namespace TookanTech\Chapaar\Listeners;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use TookanTech\Chapaar\Enums\LogLevel;
use TookanTech\Chapaar\Events\SmsSent;

class StoreSmsMessage
{
    public function handle(SmsSent $event): void
    {
        if (! $this->shouldStore($event->isSuccess)) {
            return;
        }

        $modelClass = $this->resolveModelClass();

        $modelClass::query()->create([
            'driver' => $event->message->getDriver(),
            'template_name' => $this->normalizeTemplate($event->message->getTemplate()),
            'tokens' => $this->normalizeTokens($event->message->getTokens()),
            'receptor' => $this->normalizeReceptor($event->message->getTo()),
            'status' => $event->status,
            'response' => $event->isSuccess ? null : $event->response,
        ]);
    }

    protected function shouldStore(bool $isSuccess): bool
    {
        if (! config('chapaar.logging.status')) {
            return false;
        }

        $logLevel = LogLevel::tryFrom((string) config('chapaar.logging.log_level'));

        return $logLevel !== null && $logLevel->shouldLog($isSuccess);
    }

    /**
     * @return class-string<Model>
     */
    protected function resolveModelClass(): string
    {
        $modelClass = config('chapaar.logging.model');

        if (! is_string($modelClass) || ! is_a($modelClass, Model::class, true)) {
            throw new InvalidArgumentException('Configured chapaar.logging.model must be a valid Eloquent model class.');
        }

        return $modelClass;
    }

    protected function normalizeTemplate(mixed $template): ?string
    {
        if ($template === null || $template === '' || $template === 0 || $template === '0') {
            return null;
        }

        return (string) $template;
    }

    /**
     * @return array<int|string, mixed>|null
     */
    protected function normalizeTokens(mixed $tokens): ?array
    {
        if (empty($tokens)) {
            return null;
        }

        if (is_array($tokens)) {
            return $tokens;
        }

        if (is_string($tokens)) {
            return explode(';', $tokens);
        }

        return [$tokens];
    }

    /**
     * @param  array<int, string>|string  $receptor
     */
    protected function normalizeReceptor(array|string $receptor): string
    {
        if (is_array($receptor)) {
            return implode(',', $receptor);
        }

        return $receptor;
    }
}
