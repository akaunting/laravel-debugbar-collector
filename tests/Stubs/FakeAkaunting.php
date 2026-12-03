<?php

namespace Akaunting\DebugbarCollector\Tests\Stubs;

use Throwable;

/**
 * Holds the state returned by the Akaunting stubs (App\* classes and helpers)
 * so that each test can describe the installation it needs.
 */
class FakeAkaunting
{
    public static $companyId = null;

    public static $dateFormat = 'd M Y';

    public static $settings = [];

    /** @var array alias => version of the module files on disk */
    public static $moduleFiles = [];

    /** @var array App\Models\* records keyed by model class */
    public static $records = [];

    public static $info = [];

    public static $versions = [];

    public static $phpExtensions = [];

    public static $requirements = [];

    /** @var Throwable|null thrown by App\Utilities\Info when set */
    public static $exception = null;

    public static function reset()
    {
        static::$companyId = null;
        static::$dateFormat = 'd M Y';
        static::$settings = [];
        static::$moduleFiles = [];
        static::$records = [];
        static::$info = [];
        static::$versions = [];
        static::$phpExtensions = [];
        static::$requirements = [];
        static::$exception = null;
    }

    public static function throwIfNeeded()
    {
        if (static::$exception) {
            throw static::$exception;
        }
    }
}
