<?php

namespace Akaunting\DebugbarCollector\Tests;

use Akaunting\DebugbarCollector\ServerCollector;
use Akaunting\DebugbarCollector\Tests\Stubs\FakeAkaunting;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

class ServerCollectorTest extends TestCase
{
    public function test_it_reads_php_and_mysql_versions()
    {
        FakeAkaunting::$versions = [
            'php' => '8.2.12',
            'mysql' => '8.0.36',
        ];

        $data = (new ServerCollector())->collect();

        $this->assertSame('8.2.12', $data['PHP']);
        $this->assertSame('8.0.36', $data['MySQL']);
    }

    public function test_it_falls_back_when_versions_are_missing()
    {
        $data = (new ServerCollector())->collect();

        $this->assertSame(phpversion(), $data['PHP']);
        $this->assertSame('0.0.0', $data['MySQL']);
    }

    public function test_it_skips_what_debugbar_already_shows()
    {
        $data = (new ServerCollector())->collect();

        $this->assertArrayNotHasKey('Laravel', $data);
        $this->assertArrayNotHasKey('Environment', $data);
        $this->assertArrayNotHasKey('Debug Mode', $data);
    }

    public function test_it_collects_server_details()
    {
        FakeAkaunting::$requirements = ['curl' => 'missing'];
        FakeAkaunting::$phpExtensions = ['mbstring'];

        $data = (new ServerCollector())->collect();

        $this->assertSame(ini_get('memory_limit'), $data['Memory Limit']);
        $this->assertSame(PHP_OS, $data['PHP OS']);
        $this->assertSame(PHP_SAPI, $data['PHP SAPI']);
        $this->assertFormattedContains('curl', $data['Requirements']);
        $this->assertFormattedContains('mbstring', $data['PHP Extensions']);
        $this->assertArrayNotHasKey('Error', $data);
    }

    public function test_it_caches_the_requirements_check()
    {
        FakeAkaunting::$requirements = ['curl' => 'missing'];

        (new ServerCollector())->collect();
        $data = (new ServerCollector())->collect();

        $this->assertSame(1, FakeAkaunting::$requirementChecks);
        $this->assertFormattedContains('curl', $data['Requirements']);

        Cache::forget(ServerCollector::REQUIREMENTS_CACHE_KEY);
        FakeAkaunting::$requirements = [];

        $data = (new ServerCollector())->collect();

        $this->assertSame(2, FakeAkaunting::$requirementChecks);
        $this->assertFormattedNotContains('curl', $data['Requirements']);
    }

    public function test_it_caches_an_empty_requirements_result()
    {
        (new ServerCollector())->collect();
        (new ServerCollector())->collect();

        $this->assertSame(1, FakeAkaunting::$requirementChecks);
    }

    public function test_it_collects_drivers_and_writable_paths()
    {
        $data = (new ServerCollector())->collect();

        $this->assertFormattedContains('Cache', $data['Drivers']);
        $this->assertFormattedContains('array', $data['Drivers']);
        $this->assertFormattedContains('storage/logs', $data['Writable Paths']);
        $this->assertFormattedContains('bootstrap/cache', $data['Writable Paths']);
    }

    public function test_it_keeps_basic_details_when_akaunting_fails()
    {
        FakeAkaunting::$exception = new RuntimeException('Database is not ready');

        $data = (new ServerCollector())->collect();

        $this->assertSame('Database is not ready', $data['Error']);
        $this->assertSame(phpversion(), $data['PHP']);
        $this->assertSame(ini_get('memory_limit'), $data['Memory Limit']);
    }

    public function test_it_defines_its_widget()
    {
        $collector = new ServerCollector();

        $this->assertSame('server', $collector->getName());
        $widget = $collector->getWidgets()['server'];

        $this->assertSame('server', $widget['map']);
        $this->assertSame($this->isLegacyDebugbar() ? 'server' : 'server-cog', $widget['icon']);
        $this->assertStringStartsWith('PhpDebugBar.Widgets.', $widget['widget']);
    }
}
