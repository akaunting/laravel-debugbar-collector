<?php

namespace App\Utilities;

use Akaunting\DebugbarCollector\Tests\Stubs\FakeAkaunting;

class Info
{
    public static function all()
    {
        FakeAkaunting::throwIfNeeded();

        return FakeAkaunting::$info;
    }

    public static function versions()
    {
        FakeAkaunting::throwIfNeeded();

        return FakeAkaunting::$versions;
    }

    public static function phpExtensions()
    {
        FakeAkaunting::throwIfNeeded();

        return FakeAkaunting::$phpExtensions;
    }
}
