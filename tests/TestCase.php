<?php

namespace Fronx\OneTimeCodes\Tests;

use Fronx\OneTimeCodes\OneTimeCodesServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        (include __DIR__.'/../database/migrations/create_one_time_codes_table.php.stub')->up();
    }

    /**
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [OneTimeCodesServiceProvider::class];
    }

    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('database.default', 'testing');
    }
}
