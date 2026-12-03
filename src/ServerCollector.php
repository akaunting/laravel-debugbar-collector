<?php

namespace Akaunting\DebugbarCollector;

use App\Utilities\Info;
use App\Utilities\Installer;
use DebugBar\DataCollector\DataCollector;
use DebugBar\DataCollector\DataCollectorInterface;
use DebugBar\DataCollector\Renderable;
use Throwable;

class ServerCollector extends DataCollector implements DataCollectorInterface, Renderable
{
    /**
     * Called by the DebugBar when data needs to be collected
     *
     * @return array Collected data
     */
    public function collect()
    {
        $dumper = DataCollector::getDefaultVarDumper();

        $data = [
            'PHP' => phpversion(),
            'MySQL' => '0.0.0',
            'Laravel' => app()->version(),
            'Environment' => app()->environment(),
            'Debug Mode' => config('app.debug') ? 'On' : 'Off',
            'Memory Limit' => ini_get('memory_limit'),
            'Execution Time' => ini_get('max_execution_time'),
            'PHP OS' => PHP_OS,
            'PHP SAPI' => PHP_SAPI,
            'PHP Timezone' => ini_get('date.timezone'),
            'Drivers' => $dumper->renderVar($this->getDrivers()),
            'Writable Paths' => $dumper->renderVar($this->getWritablePaths()),
        ];

        try {
            $versions = Info::versions();

            $data['PHP'] = ! empty($versions['php']) ? $versions['php'] : $data['PHP'];
            $data['MySQL'] = ! empty($versions['mysql']) ? $versions['mysql'] : $data['MySQL'];

            $data['Requirements'] = $dumper->renderVar(Installer::checkServerRequirements());
            $data['PHP Extensions'] = $dumper->renderVar(Info::phpExtensions());
        } catch (Throwable $e) {
            $data['Error'] = $e->getMessage();
        }

        return $data;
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
    public function getName()
    {
        return 'server';
    }

    public function getWidgets()
    {
        return [
            "server" => [
                "title" => "Server",
                "icon" => "server",
                "widget" => "PhpDebugBar.Widgets.HtmlVariableListWidget",
                "map" => "server",
                "default" => "{}",
            ],
        ];
    }
}
