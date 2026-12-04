<?php

namespace Akaunting\DebugbarCollector;

use Akaunting\DebugbarCollector\Traits\Debugbar;
use App\Utilities\Info;
use App\Utilities\Installer;
use DebugBar\DataCollector\DataCollector;
use DebugBar\DataCollector\DataCollectorInterface;
use DebugBar\DataCollector\Renderable;
use Illuminate\Support\Facades\Cache;
use Throwable;

class ServerCollector extends DataCollector implements DataCollectorInterface, Renderable
{
    use Debugbar;

    /**
     * Cache key holding the result of the server requirements check
     */
    public const REQUIREMENTS_CACHE_KEY = 'akaunting-debugbar-collector.requirements';

    /**
     * How long (in seconds) the server requirements check is cached
     */
    public const REQUIREMENTS_CACHE_TTL = 600;

    /**
     * Called by the DebugBar when data needs to be collected
     *
     * @return array Collected data
     */
    public function collect(): array
    {
        $data = [
            'PHP' => phpversion(),
            'MySQL' => '0.0.0',
            'Memory Limit' => ini_get('memory_limit'),
            'Execution Time' => ini_get('max_execution_time'),
            'PHP OS' => PHP_OS,
            'PHP SAPI' => PHP_SAPI,
            'PHP Timezone' => ini_get('date.timezone'),
            'Drivers' => $this->formatValue($this->getDrivers()),
            'Writable Paths' => $this->formatValue($this->getWritablePaths()),
        ];

        try {
            $versions = Info::versions();

            $data['PHP'] = ! empty($versions['php']) ? $versions['php'] : $data['PHP'];
            $data['MySQL'] = ! empty($versions['mysql']) ? $versions['mysql'] : $data['MySQL'];

            $data['Requirements'] = $this->formatValue($this->getRequirements());
            $data['PHP Extensions'] = $this->formatValue(Info::phpExtensions());
        } catch (Throwable $e) {
            $data['Error'] = $e->getMessage();
        }

        return $data;
    }

    /**
     * Returns the missing server requirements
     *
     * The check starts a separate "php artisan" process (about half a second),
     * so it is cached instead of running on each request
     *
     * @return array
     */
    protected function getRequirements()
    {
        return Cache::remember(static::REQUIREMENTS_CACHE_KEY, static::REQUIREMENTS_CACHE_TTL, function () {
            return Installer::checkServerRequirements();
        });
    }

    /**
     * Returns the drivers the application is configured to use
     *
     * @return array
     */
    protected function getDrivers()
    {
        return [
            'Database' => config('database.default'),
            'Cache' => config('cache.default'),
            'Queue' => config('queue.default'),
            'Session' => config('session.driver'),
            'Mail' => config('mail.default'),
            'Filesystem' => config('filesystems.default'),
        ];
    }

    /**
     * Returns whether the paths Akaunting writes to are writable
     *
     * @return array
     */
    protected function getWritablePaths()
    {
        $paths = [];

        foreach (['storage/app', 'storage/framework', 'storage/logs', 'bootstrap/cache'] as $path) {
            $paths[$path] = is_writable(base_path($path));
        }

        return $paths;
    }

    /**
     * Returns the unique name of the collector
     *
     * @return string
     */
    public function getName(): string
    {
        return 'server';
    }

    public function getWidgets(): array
    {
        return $this->makeWidget('Server', 'server', 'server-cog');
    }
}
