<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use TookanTech\Chapaar\ChapaarServiceProvider;
use TookanTech\Chapaar\Drivers\Kavenegar\KavenegarMessage;
use TookanTech\Chapaar\Enums\Drivers;
use TookanTech\Chapaar\Enums\LogLevel;
use TookanTech\Chapaar\Events\SmsSent;
use TookanTech\Chapaar\Models\SmsMessage;

beforeEach(function () {
    config()->set('chapaar.logging.status', true);
    config()->set('chapaar.logging.log_level', LogLevel::All->value);
    config()->set('chapaar.logging.table_name', 'sms_messages');
    config()->set('chapaar.logging.model', SmsMessage::class);

    (new ChapaarServiceProvider($this->app))->packageBooted();
    Artisan::call('migrate');
});

it('stores an sms message with null response on successful sms sent event', function () {
    $message = (new KavenegarMessage)
        ->setTo('09123456789')
        ->setTemplate('otp-login')
        ->setTokens(['123456', 'Chapaar']);

    Event::dispatch(new SmsSent($message, 200, true, null));

    $record = SmsMessage::query()->first();

    expect($record)->not->toBeNull()
        ->and($record->driver)->toBe(Drivers::KAVENEGAR)
        ->and($record->template_name)->toBe('otp-login')
        ->and($record->tokens)->toBe(['123456', 'Chapaar'])
        ->and($record->receptor)->toBe('09123456789')
        ->and($record->status)->toBe(200)
        ->and($record->response)->toBeNull();
});

it('stores the error response on failed sms sent event', function () {
    $message = (new KavenegarMessage)
        ->setTo(['09120000001', '09120000002'])
        ->setContent('Hello world');

    $errorPayload = ['return' => ['status' => 411, 'message' => 'Invalid receptor']];

    Event::dispatch(new SmsSent($message, 411, false, $errorPayload));

    $record = SmsMessage::query()->first();

    expect($record)->not->toBeNull()
        ->and($record->driver)->toBe(Drivers::KAVENEGAR)
        ->and($record->template_name)->toBeNull()
        ->and($record->tokens)->toBeNull()
        ->and($record->receptor)->toBe('09120000001,09120000002')
        ->and($record->status)->toBe(411)
        ->and($record->response)->toBe($errorPayload);
});

it('respects configured log level when storing events', function (string $logLevel, bool $isSuccess, int $expectedCount) {
    config()->set('chapaar.logging.log_level', $logLevel);

    $message = (new KavenegarMessage)
        ->setTo('09123456789')
        ->setContent('Test');

    Event::dispatch(new SmsSent($message, $isSuccess ? 200 : 500, $isSuccess, $isSuccess ? null : ['error' => 'failed']));

    expect(SmsMessage::query()->count())->toBe($expectedCount);
})->with([
    'all logs success' => [LogLevel::All->value, true, 1],
    'all logs failed' => [LogLevel::All->value, false, 1],
    'success logs success' => [LogLevel::Success->value, true, 1],
    'success skips failed' => [LogLevel::Success->value, false, 0],
    'failed skips success' => [LogLevel::Failed->value, true, 0],
    'failed logs failed' => [LogLevel::Failed->value, false, 1],
]);

it('does not store records when logging status is disabled', function () {
    config()->set('chapaar.logging.status', false);

    $message = (new KavenegarMessage)
        ->setTo('09123456789')
        ->setContent('Test');

    Event::dispatch(new SmsSent($message, 200, true, null));

    expect(SmsMessage::query()->count())->toBe(0);
});

it('stores records using a custom table name and model', function () {
    Schema::dropIfExists('custom_sms_logs');
    config()->set('chapaar.logging.table_name', 'custom_sms_logs');

    $customModel = new class extends SmsMessage {};
    config()->set('chapaar.logging.model', $customModel::class);

    $migration = require __DIR__.'/../../database/migrations/2023_02_20_000000_create_sms_messages_table.php';
    $migration->up();

    $message = (new KavenegarMessage)
        ->setTo('09123456789')
        ->setContent('Custom table test');

    Event::dispatch(new SmsSent($message, 200, true, null));

    $this->assertDatabaseHas('custom_sms_logs', [
        'driver' => Drivers::KAVENEGAR->value,
        'receptor' => '09123456789',
        'status' => 200,
    ]);
});
