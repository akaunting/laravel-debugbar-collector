<?php

namespace App\Models;

use Illuminate\Support\Collection;

/**
 * Minimal stand-in for an Eloquent query: scopes are ignored and the records are counted.
 */
class Query
{
    public function __construct(protected Collection $records)
    {
    }

    public function __call($method, $parameters)
    {
        return $this;
    }

    public function count()
    {
        return $this->records->count();
    }
}
