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
        $data = [
            'PHP' => phpversion(),
            'MySQL' => '0.0.0',
            'Memory Limit' => ini_get('memory_limit'),
            'Execution Time' => ini_get('max_execution_time'),
            'PHP OS' => PHP_OS,
            'PHP SAPI' => PHP_SAPI,
            'PHP Timezone' => ini_get('date.timezone'),
        ];

        try {
            $versions = Info::versions();

            $data['PHP'] = ! empty($versions['php']) ? $versions['php'] : $data['PHP'];
            $data['MySQL'] = ! empty($versions['mysql']) ? $versions['mysql'] : $data['MySQL'];

            $dumper = DataCollector::getDefaultVarDumper();

            $data['Requirements'] = $dumper->renderVar(Installer::checkServerRequirements());
            $data['PHP Extensions'] = $dumper->renderVar(Info::phpExtensions());
        } catch (Throwable $e) {
            $data['Error'] = $e->getMessage();
        }

        return $data;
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
                "icon" => "archive",
                "widget" => "PhpDebugBar.Widgets.HtmlVariableListWidget",
                "map" => "server",
                "default" => "{}",
            ],
        ];
    }
}
