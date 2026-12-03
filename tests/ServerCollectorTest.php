<?php

namespace Akaunting\DebugbarCollector\Tests;

use Akaunting\DebugbarCollector\ServerCollector;
use Akaunting\DebugbarCollector\Tests\Stubs\FakeAkaunting;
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

    public function test_it_collects_server_details()
    {
        FakeAkaunting::$requirements = ['curl' => 'missing'];
        FakeAkaunting::$phpExtensions = ['mbstring'];

        $data = (new ServerCollector())->collect();

        $this->assertSame(ini_get('memory_limit'), $data['Memory Limit']);
        $this->assertSame(PHP_OS, $data['PHP OS']);
        $this->assertSame(PHP_SAPI, $data['PHP SAPI']);
        $this->assertStringContainsString('curl', $data['Requirements']);
        $this->assertStringContainsString('mbstring', $data['PHP Extensions']);
        $this->assertArrayNotHasKey('Error', $data);
    }

    public function test_it_collects_laravel_environment()
    {
        $data = (new ServerCollector())->collect();

        $this->assertSame($this->app->version(), $data['Laravel']);
        $this->assertSame('testing', $data['Environment']);
        $this->assertContains($data['Debug Mode'], ['On', 'Off']);
        $this->assertStringContainsString('Cache', $data['Drivers']);
        $this->assertStringContainsString('array', $data['Drivers']);
        $this->assertStringContainsString('storage/logs', $data['Writable Paths']);
        $this->assertStringContainsString('bootstrap/cache', $data['Writable Paths']);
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
        $this->assertSame('server', $collector->getWidgets()['server']['map']);
    }
}
