<?php

namespace Paraguay\Regions;

use InvalidArgumentException;
use Paraguay\Regions\Models\City;
use Paraguay\Regions\Models\Department;
use Paraguay\Regions\Models\Neighborhood;

class Regions
{
    /**
     * Default model classes, keyed like the "models" config option.
     *
     * @var array<string, class-string<\Illuminate\Database\Eloquent\Model>>
     */
    public const MODELS = [
        'department' => Department::class,
        'city' => City::class,
        'neighborhood' => Neighborhood::class,
    ];

    /**
     * Default table names, keyed like the "table_names" config option.
     *
     * @var array<string, string>
     */
    public const TABLES = [
        'departments' => 'departments',
        'cities' => 'cities',
        'neighborhoods' => 'neighborhoods',
    ];

    /**
     * Get the model class configured for a region type.
     *
     * @param  string  $key  One of "department", "city" or "neighborhood".
     * @return class-string<\Illuminate\Database\Eloquent\Model>
     *
     * @throws \InvalidArgumentException
     */
    public static function model(string $key): string
    {
        if (! array_key_exists($key, self::MODELS)) {
            throw new InvalidArgumentException("Unknown Paraguay regions model [{$key}].");
        }

        return config("paraguay-regions.models.{$key}") ?: self::MODELS[$key];
    }

    /**
     * Get the table name configured for a region type.
     *
     * @param  string  $key  One of "departments", "cities" or "neighborhoods".
     * @return string
     *
     * @throws \InvalidArgumentException
     */
    public static function table(string $key): string
    {
        if (! array_key_exists($key, self::TABLES)) {
            throw new InvalidArgumentException("Unknown Paraguay regions table [{$key}].");
        }

        return config("paraguay-regions.table_names.{$key}") ?: self::TABLES[$key];
    }
}
