<?php

namespace App\Traits;

use Akaunting\DebugbarCollector\Tests\Stubs\FakeAkaunting;

trait Modules
{
    public function moduleExists($alias)
    {
        return array_key_exists($alias, FakeAkaunting::$moduleFiles);
    }
}
