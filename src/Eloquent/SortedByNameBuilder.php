<?php

namespace Paraguay\Regions\Eloquent;

use Illuminate\Database\Eloquent\Builder;

/**
 * Sorts retrieved models by name when the query has no order of its own.
 *
 * The order is only added when models are fetched (get, cursor, pluck and everything
 * built on them: first, find, paginate, relationships...), never to aggregates,
 * exists checks, withCount or other subqueries. PostgreSQL and SQL Server reject an
 * ORDER BY on a non-grouped column there, which a plain global orderBy scope causes.
 */
class SortedByNameBuilder extends Builder
{
    /**
     * Name of the global scope that enables the default order; remove it with
     * withoutGlobalScope('order_by_name') or withoutGlobalScopes().
     *
     * @var string
     */
    public const SCOPE = 'order_by_name';

    /**
     * Execute the query as a "select" statement.
     *
     * @param  array|string  $columns
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function get($columns = ['*'])
    {
        if ($this->shouldSortByName()) {
            return $this->sortedByName()->get($columns);
        }

        return parent::get($columns);
    }

    /**
     * Get a lazy collection for the given query.
     *
     * @return \Illuminate\Support\LazyCollection
     */
    public function cursor()
    {
        if ($this->shouldSortByName()) {
            return $this->sortedByName()->cursor();
        }

        return parent::cursor();
    }

    /**
     * Get a collection with the values of a given column.
     *
     * @param  string|\Illuminate\Contracts\Database\Query\Expression  $column
     * @param  string|null  $key
     * @return \Illuminate\Support\Collection
     */
    public function pluck($column, $key = null)
    {
        if ($this->shouldSortByName()) {
            return $this->sortedByName()->pluck($column, $key);
        }

        return parent::pluck($column, $key);
    }

    /**
     * Get a copy of the query ordered by name, leaving this one untouched so it can be
     * reused for counts or other aggregates.
     *
     * @return static
     */
    protected function sortedByName()
    {
        return (clone $this)->orderBy($this->model->qualifyColumn('name'));
    }

    /**
     * Determine whether the default name order applies to the query.
     *
     * @return bool
     */
    protected function shouldSortByName()
    {
        $query = $this->getQuery();

        return isset($this->scopes[self::SCOPE])
            && empty($query->orders)
            && empty($query->unionOrders)
            && empty($query->unions)
            && empty($query->groups)
            && is_null($query->aggregate)
            && ! $query->distinct;
    }
}
