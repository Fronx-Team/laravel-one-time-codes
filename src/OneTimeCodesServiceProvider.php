<?php

namespace Fronx\OneTimeCodes;

use Fronx\OneTimeCodes\Models\OneTimeCode;
use Fronx\OneTimeCodes\Notifications\VerificationCode;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class OneTimeCodesServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('laravel-one-time-codes')
            ->hasConfigFile()
            ->hasMigration('create_one_time_codes_table');
    }

    /**
     * Let the application replace the model and the notification, by their class names in the config file.
     */
    public function packageRegistered(): void
    {
        $this->app->bind(OneTimeCode::class, config()->string('one-time-codes.model'));
        $this->app->bind(VerificationCode::class, config()->string('one-time-codes.notification'));
    }
}
