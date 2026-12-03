<?php

namespace App\Utilities;

use Akaunting\DebugbarCollector\Tests\Stubs\FakeAkaunting;

class Installer
{
    public static function checkServerRequirements()
    {
        return FakeAkaunting::$requirements;
    }
}
