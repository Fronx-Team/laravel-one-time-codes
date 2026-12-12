<?php

namespace Fronx\OneTimeCodes\Tests;

use Fronx\OneTimeCodes\OneTimeCodesServiceProvider;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        $packageDirectory = dirname(__DIR__);
        (include "{$packageDirectory}/database/migrations/create_one_time_codes_table.php.stub")->up();

        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->string('email');
            $table->timestamps();
        });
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
        $encodedApplicationKey = base64_encode(random_bytes(32));
        $app['config']->set('app.key', "base64:{$encodedApplicationKey}");
    }
}
