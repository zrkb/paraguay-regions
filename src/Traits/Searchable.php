<?php

namespace Paraguay\Regions\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

trait Searchable
{
    /**
     * Tables known to have a "slug" column, keyed by connection and table.
     *
     * @var array<string, bool>
     */
    protected static array $tablesWithSlug = [];

    /**
     * Boot the trait: keep the slug in sync with the name.
     *
     * @return void
     */
    public static function bootSearchable(): void
    {
        static::saving(function (Model $model) {
            if (($model->isDirty('name') || blank($model->getAttribute('slug'))) && static::hasSlugColumn($model)) {
                $model->setAttribute('slug', Str::slug((string) $model->getAttribute('name')));
            }
        });
    }

    /**
     * Scope a query to the rows whose name contains the term, ignoring case and accents
     * ("asuncion" finds "Asunción", "nu guazu" finds "Ñu Guazú").
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  string  $term
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeSearch(Builder $query, string $term): Builder
    {
        return $query->where($this->qualifyColumn('slug'), 'like', '%'.Str::slug($term).'%');
    }

    /**
     * Determine whether the model's table has the "slug" column (added in 8.0).
     *
     * @param  \Illuminate\Database\Eloquent\Model  $model
     * @return bool
     */
    protected static function hasSlugColumn(Model $model): bool
    {
        $key = $model->getConnectionName().'|'.$model->getTable();

        return static::$tablesWithSlug[$key] ??= $model->getConnection()->getSchemaBuilder()->hasColumn($model->getTable(), 'slug');
    }
}
