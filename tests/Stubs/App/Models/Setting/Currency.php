<?php

namespace App\Models\Setting;

use App\Models\Model;

class Currency extends Model
{
    public static function code($code)
    {
        return static::records()->filter(fn ($currency) => $currency->code == $code)->values();
    }
}
