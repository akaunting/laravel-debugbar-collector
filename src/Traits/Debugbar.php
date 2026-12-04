<?php

namespace Akaunting\DebugbarCollector\Traits;

use DebugBar\DataCollector\DataCollector;

/**
 * Keeps the collectors working with both Laravel Debugbar 3 (php-debugbar 1.x/2.x)
 * and Laravel Debugbar 4 (php-debugbar 3.x), which changed how values are dumped
 * and which icon set is used.
 */
trait Debugbar
{
    /**
     * Whether the installed php-debugbar is older than 3.x (Laravel Debugbar 3)
     */
    protected function isLegacyDebugbar(): bool
    {
        return method_exists(DataCollector::class, 'getDefaultVarDumper');
    }

    /**
     * Formats an array or object so the widget can display it
     */
    protected function formatValue(mixed $value): mixed
    {
        if ($this->isLegacyDebugbar()) {
            return DataCollector::getDefaultVarDumper()->renderVar($value);
        }

        return $this->getDataFormatter()->formatVar($value);
    }

    /**
     * Builds the widget definition of the collector
     *
     * @param  string $legacy_icon Font Awesome icon used by Laravel Debugbar 3
     * @param  string $icon Tabler icon used by Laravel Debugbar 4
     */
    protected function makeWidget(string $title, string $legacy_icon, string $icon): array
    {
        $name = $this->getName();

        if ($this->isLegacyDebugbar()) {
            $widget = 'PhpDebugBar.Widgets.HtmlVariableListWidget';
        } else {
            $widget = match (true) {
                $this->isJsonVarDumperUsed() => 'PhpDebugBar.Widgets.JsonVariableListWidget',
                $this->isHtmlVarDumperUsed() => 'PhpDebugBar.Widgets.HtmlVariableListWidget',
                default => 'PhpDebugBar.Widgets.VariableListWidget',
            };
        }

        return [
            $name => [
                'title' => $title,
                'icon' => $this->isLegacyDebugbar() ? $legacy_icon : $icon,
                'widget' => $widget,
                'map' => $name,
                'default' => '{}',
            ],
        ];
    }
}
