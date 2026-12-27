<?php

use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use TookanTech\Chapaar\Chapaar;
use TookanTech\Chapaar\ChapaarServiceProvider;
use TookanTech\Chapaar\Contracts\DriverConnector;
use TookanTech\Chapaar\Drivers\Kavenegar\KavenegarMessage;
use TookanTech\Chapaar\Enums\Drivers;
use TookanTech\Chapaar\Enums\LogLevel;
use TookanTech\Chapaar\Exceptions\ApiException;
use TookanTech\Chapaar\Models\SmsMessage;
use TookanTech\Chapaar\SmsChannel;
use TookanTech\Chapaar\Traits\HasResponse;

function makeFakeChapaar(DriverConnector $connector): Chapaar
{
    return new class($connector) extends Chapaar
    {
        public function __construct(protected DriverConnector $fakeConnector) {}

        protected function driver(?Drivers $driver = null): DriverConnector
        {
            return $this->fakeConnector;
        }
    };
}

function makeSuccessConnector(int $status = 200): DriverConnector
{
    return new class($status) implements DriverConnector
    {
        use HasResponse;

        public function __construct(protected int $status) {}

        public function performApi(string $url, array $params = []): object
        {
            return (object) [];
        }

        public function send($message): object
        {
            return $this->generateResponse($this->status, 'OK', $message->getDriver()->value, []);
        }

        public function verify($message): object
        {
            return $this->generateResponse($this->status, 'OK', $message->getDriver()->value, []);
        }

        public function account(): object
        {
            return (object) [];
        }

        public function outbox($page_size = 100, $page_number = 1): object
        {
            return (object) [];
        }
    };
}

function makeFailingConnector(Throwable $exception): DriverConnector
{
    return new class($exception) implements DriverConnector
    {
        use HasResponse;

        public function __construct(protected Throwable $exception) {}

        public function performApi(string $url, array $params = []): object
        {
            throw $this->exception;
        }

        public function send($message): object
        {
            throw $this->exception;
        }

        public function verify($message): object
        {
            throw $this->exception;
        }

        public function account(): object
        {
            return (object) [];
        }

        public function outbox($page_size = 100, $page_number = 1): object
        {
            return (object) [];
        }
    };
}

it('does not register package migration when logging status is disabled', function () {
    Artisan::call('migrate');

    expect(Schema::hasTable('sms_messages'))->toBeFalse();
});

it('registers and runs package migration without publishing when logging status is enabled', function () {
    config()->set('chapaar.logging.status', true);

    (new ChapaarServiceProvider($this->app))->packageBooted();
    Artisan::call('migrate');

    expect(Schema::hasTable('sms_messages'))->toBeTrue()
        ->and(Schema::hasColumns('sms_messages', [
            'id',
            'driver',
            'template_name',
            'tokens',
            'receptor',
            'status',
            'response',
            'created_at',
            'updated_at',
        ]))->toBeTrue();
});

it('logs successful verify calls with null response', function () {
    config()->set('chapaar.logging.status', true);
    config()->set('chapaar.logging.log_level', LogLevel::All->value);

    (new ChapaarServiceProvider($this->app))->packageBooted();
    Artisan::call('migrate');

    $chapaar = makeFakeChapaar(makeSuccessConnector(200));
    $message = (new KavenegarMessage)
        ->setTo('09123456789')
        ->setTemplate('verify-code')
        ->setTokens(['987654']);

    $response = $chapaar->verify($message);

    expect($response->status)->toBe(200);

    $record = SmsMessage::query()->first();

    expect($record)->not->toBeNull()
        ->and($record->driver)->toBe(Drivers::KAVENEGAR)
        ->and($record->template_name)->toBe('verify-code')
        ->and($record->tokens)->toBe(['987654'])
        ->and($record->receptor)->toBe('09123456789')
        ->and($record->status)->toBe(200)
        ->and($record->response)->toBeNull();
});

it('logs failed calls with error response and rethrows the exception', function () {
    config()->set('chapaar.logging.status', true);
    config()->set('chapaar.logging.log_level', LogLevel::Failed->value);

    (new ChapaarServiceProvider($this->app))->packageBooted();
    Artisan::call('migrate');

    $gatewayError = (object) [
        'return' => (object) ['status' => 418, 'message' => 'Insufficient credit'],
    ];

    $chapaar = makeFakeChapaar(
        makeFailingConnector(new ApiException('Insufficient credit', 418, $gatewayError))
    );

    $message = (new KavenegarMessage)
        ->setTo('09123456789')
        ->setTemplate('verify-code')
        ->setTokens(['1111']);

    expect(fn () => $chapaar->verify($message))
        ->toThrow(ApiException::class, 'Insufficient credit');

    $record = SmsMessage::query()->first();

    expect($record)->not->toBeNull()
        ->and($record->driver)->toBe(Drivers::KAVENEGAR)
        ->and($record->template_name)->toBe('verify-code')
        ->and($record->tokens)->toBe(['1111'])
        ->and($record->receptor)->toBe('09123456789')
        ->and($record->status)->toBe(418)
        ->and($record->response)->toBe([
            'return' => ['status' => 418, 'message' => 'Insufficient credit'],
        ]);
});

it('logs notification sms calls routed through SmsChannel', function () {
    config()->set('chapaar.logging.status', true);
    config()->set('chapaar.logging.log_level', LogLevel::All->value);

    (new ChapaarServiceProvider($this->app))->packageBooted();
    Artisan::call('migrate');

    $chapaar = makeFakeChapaar(makeSuccessConnector(200));
    $channel = new SmsChannel($chapaar);

    $notifiable = new class
    {
        public function routeNotificationFor(): string
        {
            return '09129998877';
        }
    };

    $notification = new class extends Notification
    {
        public function toSms(): KavenegarMessage
        {
            return (new KavenegarMessage)
                ->setTemplate('invoice-paid')
                ->setTokens(['INV-42']);
        }
    };

    $channel->send($notifiable, $notification);

    $record = SmsMessage::query()->first();

    expect($record)->not->toBeNull()
        ->and($record->driver)->toBe(Drivers::KAVENEGAR)
        ->and($record->template_name)->toBe('invoice-paid')
        ->and($record->tokens)->toBe(['INV-42'])
        ->and($record->receptor)->toBe('09129998877')
        ->and($record->status)->toBe(200)
        ->and($record->response)->toBeNull();
});
