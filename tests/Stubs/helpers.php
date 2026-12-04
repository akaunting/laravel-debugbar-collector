<?php

/*
 * Stubs of the Akaunting helper functions used by the collectors.
 */

use Akaunting\DebugbarCollector\Tests\Stubs\FakeAkaunting;
use Illuminate\Support\Fluent;

if (! function_exists('company_id')) {
    function company_id()
    {
        return FakeAkaunting::$companyId;
    }
}

if (! function_exists('company_date_format')) {
    function company_date_format()
    {
        return FakeAkaunting::$dateFormat;
    }
}

if (! function_exists('company_date')) {
    function company_date($date)
    {
        return $date->format(company_date_format());
    }
}

if (! function_exists('setting')) {
    function setting($key, $default = null)
    {
        return FakeAkaunting::$settings[$key] ?? $default;
    }
}

if (! function_exists('module')) {
    function module($alias)
    {
        return new Fluent(['version' => FakeAkaunting::$moduleFiles[$alias] ?? null]);
    }
}

if (! function_exists('user_model_class')) {
    function user_model_class()
    {
        return \App\Models\Auth\User::class;
    }
}
