<?php

use Illuminate\Support\Facades\Artisan;
use TookanTech\Chapaar\ChapaarServiceProvider;
use TookanTech\Chapaar\Enums\Drivers;
use TookanTech\Chapaar\Models\SmsMessage;

beforeEach(function () {
    config()->set('chapaar.logging.status', true);
    config()->set('chapaar.logging.keep_days', 365);

    (new ChapaarServiceProvider($this->app))->packageBooted();
    Artisan::call('migrate');
});

it('deletes sms logs older than configured keep_days and keeps recent records', function () {
    $this->travelTo('2026-06-01 12:00:00');

    $expired = SmsMessage::query()->create([
        'driver' => Drivers::KAVENEGAR,
        'receptor' => '09120000001',
        'status' => 200,
    ]);
    $expired->forceFill(['created_at' => now()->subDays(366)])->save();

    $recent = SmsMessage::query()->create([
        'driver' => Drivers::KAVENEGAR,
        'receptor' => '09120000002',
        'status' => 200,
    ]);
    $recent->forceFill(['created_at' => now()->subDays(100)])->save();

    $this->artisan('chapaar:clean-logs')
        ->expectsOutput('Deleted 1 SMS log record(s) older than 365 day(s).')
        ->assertSuccessful();

    $this->assertModelMissing($expired);
    $this->assertModelExists($recent);
});

it('supports overriding keep days with the days option', function () {
    $this->travelTo('2026-06-01 12:00:00');

    $olderThan30Days = SmsMessage::query()->create([
        'driver' => Drivers::SMSIR,
        'receptor' => '09120000003',
        'status' => 1,
    ]);
    $olderThan30Days->forceFill(['created_at' => now()->subDays(45)])->save();

    $within30Days = SmsMessage::query()->create([
        'driver' => Drivers::SMSIR,
        'receptor' => '09120000004',
        'status' => 1,
    ]);
    $within30Days->forceFill(['created_at' => now()->subDays(15)])->save();

    $this->artisan('chapaar:clean-logs', ['--days' => 30])
        ->expectsOutput('Deleted 1 SMS log record(s) older than 30 day(s).')
        ->assertSuccessful();

    $this->assertModelMissing($olderThan30Days);
    $this->assertModelExists($within30Days);
});

it('fails when given an invalid days value', function () {
    $this->artisan('chapaar:clean-logs', ['--days' => -5])
        ->expectsOutput('The keep days value must be a non-negative integer.')
        ->assertFailed();
});
