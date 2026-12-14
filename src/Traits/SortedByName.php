<?php

namespace Paraguay\Regions\Traits;

use Paraguay\Regions\Eloquent\SortedByNameBuilder;

trait SortedByName
{
    /**
     * Boot the trait: register the scope that turns the default name order on.
     *
     * The scope itself does nothing; SortedByNameBuilder adds the order when models are
     * retrieved and the scope is still active, so it can be removed as usual with
     * withoutGlobalScope('order_by_name') or withoutGlobalScopes().
     *
     * @return void
     */
    public static function bootSortedByName()
    {
        static::addGlobalScope(SortedByNameBuilder::SCOPE, function () {
            //
        });
    }

    /**
     * Create a new Eloquent query builder for the model.
     *
     * @param  \Illuminate\Database\Query\Builder  $query
     * @return \Paraguay\Regions\Eloquent\SortedByNameBuilder
     */
    public function newEloquentBuilder($query)
    {
        return new SortedByNameBuilder($query);
    }
}
