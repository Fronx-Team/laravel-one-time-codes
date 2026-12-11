<?php

namespace Fronx\OneTimeCodes;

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
}
