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

    public static $versions = [];

    public static $phpExtensions = [];

    public static $requirements = [];

    /** @var int how many times App\Utilities\Installer::checkServerRequirements() ran */
    public static $requirementChecks = 0;

    /** @var Throwable|null thrown by App\Utilities\Info when set */
    public static $exception = null;

    /** @var Throwable|null thrown by the App\Models\* stubs when set */
    public static $modelException = null;

    public static function reset()
    {
        static::$companyId = null;
        static::$dateFormat = 'd M Y';
        static::$settings = [];
        static::$moduleFiles = [];
        static::$records = [];
        static::$versions = [];
        static::$phpExtensions = [];
        static::$requirements = [];
        static::$requirementChecks = 0;
        static::$exception = null;
        static::$modelException = null;
    }

    public static function throwIfNeeded()
    {
        if (static::$exception) {
            throw static::$exception;
        }
    }
}
