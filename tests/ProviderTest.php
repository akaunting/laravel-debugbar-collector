<?php

namespace Akaunting\DebugbarCollector\Tests;

use Akaunting\DebugbarCollector\AkauntingCollector;
use Akaunting\DebugbarCollector\ServerCollector;
use Barryvdh\Debugbar\LaravelDebugbar;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Date;
use RuntimeException;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;

class ProviderTest extends TestCase
{
    public function test_it_adds_the_collectors_to_debugbar()
    {
        $debugbar = $this->app->make($this->debugbarClass());

        $this->assertTrue($debugbar->hasCollector('akaunting'));
        $this->assertTrue($debugbar->hasCollector('server'));
        $this->assertInstanceOf(AkauntingCollector::class, $debugbar->getCollector('akaunting'));
        $this->assertInstanceOf(ServerCollector::class, $debugbar->getCollector('server'));
    }

    public function test_it_remembers_when_the_scheduler_runs()
    {
        Date::setTestNow('2026-12-03 09:00:00');

        event(new CommandStarting('schedule:run', new ArrayInput([]), new NullOutput()));

        $this->assertSame('2026-12-03 09:00:00', Cache::get(AkauntingCollector::CRON_LAST_RUN_KEY));
    }

    public function test_a_cache_failure_does_not_stop_the_scheduler()
    {
        Cache::shouldReceive('forever')->once()->andThrow(new RuntimeException('Connection refused'));

        event(new CommandStarting('schedule:run', new ArrayInput([]), new NullOutput()));

        $this->addToAssertionCount(1);
    }

    public function test_it_ignores_other_commands()
    {
        event(new CommandStarting('migrate', new ArrayInput([]), new NullOutput()));

        $this->assertNull(Cache::get(AkauntingCollector::CRON_LAST_RUN_KEY));
    }
}
