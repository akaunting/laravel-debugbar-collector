<?php

namespace Akaunting\DebugbarCollector;

use Akaunting\DebugbarCollector\AkauntingCollector;
use Akaunting\DebugbarCollector\ServerCollector;
use Barryvdh\Debugbar\LaravelDebugbar as LegacyDebugbar;
use Fruitcake\LaravelDebugbar\LaravelDebugbar;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;
use Throwable;

class Provider extends BaseServiceProvider
{
    /**
     * Register the application services.
     */
    public function register()
    {
        // Laravel Debugbar 4 moved from the Barryvdh to the Fruitcake namespace
        $debugbar_class = class_exists(LaravelDebugbar::class) ? LaravelDebugbar::class : LegacyDebugbar::class;

        $this->app->extend($debugbar_class, function ($debugbar) {
            $debugbar->addCollector(new AkauntingCollector());
            $debugbar->addCollector(new ServerCollector());

            return $debugbar;
        });
    }

    /**
     * Bootstrap the application services.
     */
    public function boot()
    {
        // Remember when the scheduler last ran, so the Akaunting tab can show whether cron works
        Event::listen(CommandStarting::class, function (CommandStarting $event) {
            if ($event->command !== 'schedule:run') {
                return;
            }

            // A cache failure must never stop the scheduled tasks from running
            try {
                Cache::forever(AkauntingCollector::CRON_LAST_RUN_KEY, now()->toDateTimeString());
            } catch (Throwable $e) {
                //
            }
        });
    }
}
