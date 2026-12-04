<?php

namespace Akaunting\DebugbarCollector\Tests;

use Akaunting\DebugbarCollector\Provider;
use Akaunting\DebugbarCollector\Tests\Stubs\FakeAkaunting;
use Barryvdh\Debugbar\LaravelDebugbar as LegacyDebugbar;
use Barryvdh\Debugbar\ServiceProvider as LegacyDebugbarServiceProvider;
use Fruitcake\LaravelDebugbar\LaravelDebugbar;
use Fruitcake\LaravelDebugbar\ServiceProvider as DebugbarServiceProvider;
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
            $this->isLegacyDebugbar() ? LegacyDebugbarServiceProvider::class : DebugbarServiceProvider::class,
            Provider::class,
        ];
    }

    protected function getEnvironmentSetUp($app)
    {
        $app['config']->set('cache.default', 'array');
    }

    /**
     * Whether Laravel Debugbar 3 (Barryvdh namespace) is installed instead of 4 (Fruitcake namespace)
     */
    protected function isLegacyDebugbar(): bool
    {
        return ! class_exists(LaravelDebugbar::class);
    }

    protected function debugbarClass(): string
    {
        return $this->isLegacyDebugbar() ? LegacyDebugbar::class : LaravelDebugbar::class;
    }

    /**
     * Asserts that a value formatted by the collector (HTML dump or JSON structure) contains the text
     */
    protected function assertFormattedContains(string $needle, mixed $formatted): void
    {
        if (! is_string($formatted)) {
            $formatted = json_encode($formatted, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }

        $this->assertStringContainsString($needle, $formatted);
    }

    /**
     * Asserts that a value formatted by the collector (HTML dump or JSON structure) does not contain the text
     */
    protected function assertFormattedNotContains(string $needle, mixed $formatted): void
    {
        if (! is_string($formatted)) {
            $formatted = json_encode($formatted, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }

        $this->assertStringNotContainsString($needle, $formatted);
    }
}
