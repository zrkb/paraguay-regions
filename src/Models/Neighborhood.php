<?php

namespace Paraguay\Regions\Models;

use Illuminate\Database\Eloquent\Model;
use Paraguay\Regions\Traits\SortedByName;

class Neighborhood extends Model
{
    use SortedByName;
    
    /**
     * The attributes that aren't mass assignable.
     *
     * @var array
     */
    protected $guarded = ['id'];

    /**
     * Get the city the neighborhood belongs to.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function city()
    {
        return $this->belongsTo(City::class);
    }
}