<?php

namespace TookanTech\Chapaar;

use GuzzleHttp\Exception\RequestException;
use Throwable;
use TookanTech\Chapaar\Contracts\DriverConnector;
use TookanTech\Chapaar\Contracts\DriverMessage;
use TookanTech\Chapaar\Enums\Drivers;
use TookanTech\Chapaar\Events\SmsSent;
use TookanTech\Chapaar\Exceptions\BaseException;

class Chapaar
{
    protected DriverConnector $driver;

    public function getDefaultSetting(): object
    {
        return $this->driver()::setting();
    }

    public function getDefaultDriver(): DriverConnector
    {
        $connector = Drivers::tryFrom(config('chapaar.default'))->connector();

        return new $connector;
    }

    public function send(DriverMessage $message): object
    {
        return $this->execute(
            $message,
            fn (DriverConnector $connector): object => $connector->send($message),
        );
    }

    public function verify(DriverMessage $message): object
    {
        return $this->execute(
            $message,
            fn (DriverConnector $connector): object => $connector->verify($message),
        );
    }

    public function account(): object
    {
        return $this->driver()->account();
    }

    public function outbox(int $page_size = 100, int $page_number = 1): object
    {
        return $this->driver()->outbox($page_size, $page_number);
    }

    /**
     * @param  callable(DriverConnector): object  $action
     *
     * @throws Throwable
     */
    protected function execute(DriverMessage $message, callable $action): object
    {
        try {
            $response = $action($this->driver($message->getDriver()));
        } catch (Throwable $exception) {
            SmsSent::dispatchIf(
                self::isLoggingEnabled(),
                $message,
                $this->extractStatusCode($exception),
                false,
                $this->extractErrorResponse($exception),
            );

            throw $exception;
        }

        SmsSent::dispatchIf(
            self::isLoggingEnabled(),
            $message,
            isset($response->status) ? (int) $response->status : null,
            true,
            null,
        );

        return $response;
    }

    protected function driver(?Drivers $driver = null): DriverConnector
    {
        if (is_null($driver)) {
            $driver = Drivers::from(config('chapaar.default'));
        }

        return new ($driver->connector());
    }

    protected static function isLoggingEnabled(): bool
    {
        return (bool) config('chapaar.logging.status');
    }

    protected function extractStatusCode(Throwable $exception): ?int
    {
        if ($exception instanceof RequestException && $exception->hasResponse()) {
            return $exception->getResponse()->getStatusCode();
        }

        $code = (int) $exception->getCode();

        return $code !== 0 ? $code : null;
    }

    /**
     * @return array<int|string, mixed>
     */
    protected function extractErrorResponse(Throwable $exception): array
    {
        if ($exception instanceof BaseException && $exception->getResponse() !== null) {
            $response = $exception->getResponse();

            if (is_array($response)) {
                return $response;
            }

            $decoded = json_decode((string) json_encode($response), true);

            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return [
            'exception' => $exception::class,
            'message' => $exception->getMessage(),
            'code' => $exception->getCode(),
        ];
    }
}
