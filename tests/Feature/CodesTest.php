<?php

namespace Paraguay\Regions\Tests\Feature;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Paraguay\Regions\Models\City;
use Paraguay\Regions\Models\Department;
use Paraguay\Regions\Models\Neighborhood;
use Paraguay\Regions\RegionsServiceProvider;
use Paraguay\Regions\Tests\TestCase;

class CodesTest extends TestCase
{
    public function test_the_migration_adds_codes_slugs_and_area(): void
    {
        $this->assertTrue(Schema::hasColumns('departments', ['code', 'slug']));
        $this->assertTrue(Schema::hasColumns('cities', ['code', 'slug']));
        $this->assertTrue(Schema::hasColumns('neighborhoods', ['code', 'slug', 'area']));
    }

    public function test_rolling_it_back_removes_the_columns(): void
    {
        $this->codesMigration()->down();

        $this->assertFalse(Schema::hasColumn('departments', 'code'));
        $this->assertFalse(Schema::hasColumn('cities', 'slug'));
        $this->assertFalse(Schema::hasColumn('neighborhoods', 'area'));
    }

    public function test_the_seed_stores_codes_slugs_and_areas(): void
    {
        $this->seedRegions();

        $this->assertSame('Asunción', Department::where('code', '00')->value('name'));
        $this->assertSame('Asunción', City::where('code', '0000')->value('name'));
        $this->assertSame(
            count(array_filter(array_column(self::dataset('neighborhoods'), 'code'))),
            Neighborhood::whereNotNull('code')->count()
        );
        $this->assertSame(0, Neighborhood::whereNotNull('code')->whereNull('area')->count());

        foreach ([Department::class, City::class, Neighborhood::class] as $model) {
            foreach ($model::all() as $row) {
                $this->assertSame(Str::slug($row->name), $row->slug, $row->name);
            }
        }
    }

    public function test_the_seed_works_before_the_new_migration_runs(): void
    {
        $this->codesMigration()->down();

        $this->artisan('paraguay-regions:seed')
            ->expectsOutputToContain('Skipping code')
            ->assertSuccessful();

        $this->assertSame(count(self::dataset('cities')), City::count());
        $this->assertSame(count(self::dataset('neighborhoods')), Neighborhood::count());
    }

    /**
     * Load a fresh instance of the migration that adds the codes.
     *
     * @return \Illuminate\Database\Migrations\Migration
     */
    protected function codesMigration()
    {
        return require __DIR__.'/../../database/migrations/'.RegionsServiceProvider::MIGRATIONS[1];
    }
}
