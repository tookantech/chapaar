<?php

namespace TookanTech\Chapaar;

use Illuminate\Support\Facades\Notification;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use TookanTech\Chapaar\Commands\CleanSmsLogsCommand;

class ChapaarServiceProvider extends PackageServiceProvider
{
    public function packageBooted(): void
    {
        Notification::extend('sms', function ($app) {
            return new SmsChannel($app->make(Chapaar::class));
        });

        if (config('chapaar.logging.status')) {
            $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        }
    }

    public function packageRegistered(): void
    {
        parent::packageRegistered();

        $this->app->register(EventServiceProvider::class);
    }

    public function configurePackage(Package $package): void
    {
        $package
            ->name('chapaar')
            ->hasTranslations()
            ->hasConfigFile()
            ->hasCommand(CleanSmsLogsCommand::class);
    }
}
