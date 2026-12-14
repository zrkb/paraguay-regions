<?php

namespace Paraguay\Regions\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Paraguay\Regions\Regions;
use Paraguay\Regions\Traits\Searchable;
use Paraguay\Regions\Traits\SortedByName;

/**
 * @property int $id
 * @property string|null $code INE 2022 code
 * @property string $name
 * @property string|null $slug
 * @property string $capital
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Paraguay\Regions\Models\City> $cities
 */
class Department extends Model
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
     * Get the table associated with the model, as set in config/paraguay-regions.php.
     *
     * @return string
     */
    public function getTable()
    {
        return $this->table ?? Regions::table('departments');
    }

    /**
     * Get the cities of the department.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function cities(): HasMany
    {
        return $this->hasMany(Regions::model('city'), 'department_id');
    }

    /**
     * Get the city that is the capital of the department.
     *
     * @return \Paraguay\Regions\Models\City|null
     */
    public function capitalCity(): ?Model
    {
        return $this->cities()->where('name', $this->capital)->first();
    }
}
