<?php

namespace Paraguay\Regions\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Paraguay\Regions\Regions;
use Paraguay\Regions\Traits\Searchable;
use Paraguay\Regions\Traits\SortedByName;

/**
 * @property int $id
 * @property int $city_id
 * @property string|null $code INE 2022 code
 * @property string $name
 * @property string|null $slug
 * @property string|null $area urban, suburban or rural (INE 2022 census)
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Paraguay\Regions\Models\City $city
 */
class Neighborhood extends Model
{
    use Searchable;
    use SortedByName;

    /**
     * The attributes that aren't mass assignable.
     *
     * @var array<int, string>
     */
    protected $guarded = ['id'];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'city_id' => 'integer',
    ];

    /**
     * Get the table associated with the model, as set in config/paraguay-regions.php.
     *
     * @return string
     */
    public function getTable()
    {
        return $this->table ?? Regions::table('neighborhoods');
    }

    /**
     * Get the city the neighborhood belongs to.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function city(): BelongsTo
    {
        return $this->belongsTo(Regions::model('city'), 'city_id');
    }
}
