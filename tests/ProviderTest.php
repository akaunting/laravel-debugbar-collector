<?php

namespace Akaunting\DebugbarCollector\Tests;

use Akaunting\DebugbarCollector\AkauntingCollector;
use Akaunting\DebugbarCollector\ServerCollector;
use Barryvdh\Debugbar\LaravelDebugbar;

class ProviderTest extends TestCase
{
    public function test_it_adds_the_collectors_to_debugbar()
    {
        $debugbar = $this->app->make(LaravelDebugbar::class);

        $this->assertTrue($debugbar->hasCollector('akaunting'));
        $this->assertTrue($debugbar->hasCollector('server'));
        $this->assertInstanceOf(AkauntingCollector::class, $debugbar->getCollector('akaunting'));
        $this->assertInstanceOf(ServerCollector::class, $debugbar->getCollector('server'));
    }
}
