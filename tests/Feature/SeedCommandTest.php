<?php

namespace Paraguay\Regions\Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Paraguay\Regions\Models\City;
use Paraguay\Regions\Models\Department;
use Paraguay\Regions\Models\Neighborhood;
use Paraguay\Regions\RegionsServiceProvider;
use Paraguay\Regions\Tests\TestCase;

class SeedCommandTest extends TestCase
{
    public function test_it_seeds_every_dataset(): void
    {
        $this->artisan('paraguay-regions:seed')
            ->expectsOutputToContain('Seeding departments')
            ->expectsOutputToContain('Seeding cities')
            ->expectsOutputToContain('Seeding neighborhoods')
            ->assertSuccessful();

        $this->assertSame(count(self::dataset('departments')), Department::count());
        $this->assertSame(count(self::dataset('cities')), City::count());
        $this->assertSame(count(self::dataset('neighborhoods')), Neighborhood::count());

        $city = self::dataset('cities')[0];
        $this->assertDatabaseHas('cities', $city);
    }

    public function test_it_fills_the_timestamps(): void
    {
        $this->seedRegions();

        foreach (['departments', 'cities', 'neighborhoods'] as $table) {
            $this->assertSame(0, DB::table($table)->whereNull('created_at')->orWhereNull('updated_at')->count(), $table);
        }
    }

    public function test_running_it_again_restores_the_data_and_keeps_created_at(): void
    {
        $this->seedRegions();

        $original = City::findOrFail(1);
        City::whereKey(1)->update(['name' => 'Changed']);

        $this->travel(1)->hours();
        $this->seedRegions();

        $city = City::findOrFail(1);
        $this->assertSame($original->name, $city->name);
        $this->assertTrue($city->created_at->eq($original->created_at));
        $this->assertTrue($city->updated_at->gt($original->updated_at));
        $this->assertSame(count(self::dataset('cities')), City::count());
    }

    public function test_running_it_again_keeps_rows_referenced_by_the_application(): void
    {
        $this->seedRegions();

        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('city_id')->constrained('cities');
        });

        try {
            DB::table('addresses')->insert(['city_id' => 1]);

            $this->seedRegions();

            $this->assertSame(1, DB::table('addresses')->where('city_id', 1)->count());
        } finally {
            Schema::drop('addresses');
        }
    }

    public function test_refresh_deletes_rows_that_are_not_in_the_data(): void
    {
        $this->seedRegions();
        $extra = Department::create(['name' => 'Extra', 'capital' => 'Extra']);

        $this->artisan('paraguay-regions:seed', ['--refresh' => true])
            ->expectsOutputToContain('Deleted existing regions data')
            ->assertSuccessful();

        $this->assertNull(Department::find($extra->id));
        $this->assertSame(count(self::dataset('departments')), Department::count());
        $this->assertSame(count(self::dataset('neighborhoods')), Neighborhood::count());
    }

    public function test_refresh_asks_for_confirmation_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('paraguay-regions:seed', ['--refresh' => true])
            ->expectsConfirmation('Are you sure you want to run this command?', 'no')
            ->assertFailed();

        $this->assertSame(0, Department::count());
    }

    public function test_refresh_runs_in_production_with_force(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('paraguay-regions:seed', ['--refresh' => true, '--force' => true])->assertSuccessful();

        $this->assertSame(count(self::dataset('departments')), Department::count());
    }

    public function test_plain_seed_runs_in_production_without_confirmation(): void
    {
        $this->app['env'] = 'production';

        $this->seedRegions();

        $this->assertSame(count(self::dataset('departments')), Department::count());
    }

    public function test_new_rows_get_ids_after_the_seeded_ones(): void
    {
        $this->seedRegions();

        $department = Department::create(['name' => 'Nuevo', 'capital' => 'Nueva']);
        $city = City::create(['department_id' => $department->id, 'name' => 'Nueva']);
        $neighborhood = Neighborhood::create(['city_id' => $city->id, 'name' => 'Nuevo']);

        $this->assertGreaterThan(max(array_column(self::dataset('departments'), 'id')), $department->id);
        $this->assertGreaterThan(max(array_column(self::dataset('cities'), 'id')), $city->id);
        $this->assertGreaterThan(max(array_column(self::dataset('neighborhoods'), 'id')), $neighborhood->id);
    }

    public function test_it_fails_when_the_tables_do_not_exist(): void
    {
        (require __DIR__.'/../../database/migrations/'.RegionsServiceProvider::MIGRATION_FILE)->down();

        $this->artisan('paraguay-regions:seed')
            ->expectsOutputToContain('Regions tables not found')
            ->assertFailed();
    }

    public function test_it_prefers_the_published_data(): void
    {
        $departments = self::dataset('departments');
        $departments[0]['name'] = 'Published name';
        $this->writeTemporaryFile(database_path('data/json/departments.json'), json_encode($departments));

        $this->seedRegions();

        $this->assertSame('Published name', Department::findOrFail($departments[0]['id'])->name);
    }

    public function test_it_fails_without_writing_when_the_data_is_invalid(): void
    {
        $this->writeTemporaryFile(database_path('data/json/cities.json'), '{not json');

        $this->artisan('paraguay-regions:seed')
            ->expectsOutputToContain('Unable to read regions data')
            ->assertFailed();

        $this->assertSame(0, Department::count());
    }
}
