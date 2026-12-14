<?php

namespace Paraguay\Regions\Models;

use Illuminate\Database\Eloquent\Model;
use Paraguay\Regions\Traits\SortedByName;

class Department extends Model
{
    use SortedByName;

    /**
     * The attributes that aren't mass assignable.
     *
     * @var array
     */
    protected $guarded = ['id'];

    /**
     * Get the cities of the department.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function cities()
    {
        return $this->hasMany(City::class);
    }
}