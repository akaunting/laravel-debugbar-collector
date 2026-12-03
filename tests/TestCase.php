<?php

namespace Akaunting\DebugbarCollector\Tests;

use Akaunting\DebugbarCollector\Provider;
use Akaunting\DebugbarCollector\Tests\Stubs\FakeAkaunting;
use Barryvdh\Debugbar\ServiceProvider as DebugbarServiceProvider;
use Orchestra\Testbench\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        FakeAkaunting::reset();
    }

    protected function getPackageProviders($app)
    {
        return [
            DebugbarServiceProvider::class,
            Provider::class,
        ];
    }

    protected function getEnvironmentSetUp($app)
    {
        $app['config']->set('cache.default', 'array');
    }
}
