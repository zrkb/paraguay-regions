<?php

namespace Paraguay\Regions\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Paraguay\Regions\Regions;
use Paraguay\Regions\Traits\Searchable;
use Paraguay\Regions\Traits\SortedByName;

/**
 * @property int $id
 * @property int $department_id
 * @property string|null $code INE 2022 code
 * @property string $name
 * @property string|null $slug
 * @property int|null $population
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Paraguay\Regions\Models\Department $department
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Paraguay\Regions\Models\Neighborhood> $neighborhoods
 */
class City extends Model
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
        'department_id' => 'integer',
        'population' => 'integer',
    ];

    /**
     * Get the table associated with the model, as set in config/paraguay-regions.php.
     *
     * @return string
     */
    public function getTable()
    {
        return $this->table ?? Regions::table('cities');
    }

    /**
     * Get the department the city belongs to.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Regions::model('department'), 'department_id');
    }

    /**
     * Get the neighborhoods of the city.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function neighborhoods(): HasMany
    {
        return $this->hasMany(Regions::model('neighborhood'), 'city_id');
    }
}
