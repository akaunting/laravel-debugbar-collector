<?php

namespace App\Models;

use Akaunting\DebugbarCollector\Tests\Stubs\FakeAkaunting;
use Illuminate\Support\Collection;

/**
 * Minimal stand-in for Akaunting's Eloquent models, backed by FakeAkaunting::$records.
 */
abstract class Model
{
    protected $attributes = [];

    public function __construct(array $attributes = [])
    {
        $this->attributes = $attributes;
    }

    public function __get($key)
    {
        return $this->attributes[$key] ?? null;
    }

    public function getAttributes()
    {
        return $this->attributes;
    }

    public static function records()
    {
        if (FakeAkaunting::$modelException) {
            throw FakeAkaunting::$modelException;
        }

        return Collection::make(FakeAkaunting::$records[static::class] ?? [])
            ->map(fn ($attributes) => new static($attributes));
    }

    public static function find($id)
    {
        return static::records()->first(fn ($model) => $model->id == $id);
    }

    public static function all($columns = ['*'])
    {
        return static::records();
    }

    public static function count()
    {
        return static::records()->count();
    }

    public static function query()
    {
        return new Query(static::records());
    }
}
