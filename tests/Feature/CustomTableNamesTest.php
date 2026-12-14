<?php

namespace Paraguay\Regions\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Paraguay\Regions\Models\City;
use Paraguay\Regions\Models\Department;
use Paraguay\Regions\Models\Neighborhood;
use Paraguay\Regions\Tests\TestCase;

class CustomTableNamesTest extends TestCase
{
    /**
     * Prefix the table names before the migration runs.
     *
     * @param  \Illuminate\Foundation\Application  $app
     * @return void
     */
    protected function defineEnvironment($app)
    {
        parent::defineEnvironment($app);

        $app['config']->set('paraguay-regions.table_names', [
            'departments' => 'py_departments',
            'cities' => 'py_cities',
            'neighborhoods' => 'py_neighborhoods',
        ]);
    }

    public function test_the_migration_uses_the_configured_tables(): void
    {
        foreach (['py_departments', 'py_cities', 'py_neighborhoods'] as $table) {
            $this->assertTrue(Schema::hasTable($table), "{$table} was not created.");
        }

        foreach (['departments', 'cities', 'neighborhoods'] as $table) {
            $this->assertFalse(Schema::hasTable($table), "{$table} should not exist.");
        }
    }

    public function test_models_and_seed_use_the_configured_tables(): void
    {
        $this->seedRegions();

        $this->assertSame('py_departments', (new Department)->getTable());
        $this->assertSame('py_cities', (new City)->getTable());
        $this->assertSame('py_neighborhoods', (new Neighborhood)->getTable());

        $this->assertSame(count(self::dataset('cities')), DB::table('py_cities')->count());
        $this->assertSame(count(self::dataset('neighborhoods')), Neighborhood::count());

        $city = City::with('department', 'neighborhoods')->findOrFail(self::dataset('neighborhoods')[0]['city_id']);

        $this->assertNotNull($city->department);
        $this->assertNotEmpty($city->neighborhoods);
        $this->assertSame($city->department->cities()->count(), $city->department->cities->count());
    }
}
