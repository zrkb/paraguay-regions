<?php

namespace Paraguay\Regions\Tests\Feature;

use Illuminate\Support\Facades\Schema;
use Paraguay\Regions\Tests\TestCase;

class MigrationTest extends TestCase
{
    public function test_it_creates_the_tables(): void
    {
        $this->assertTrue(Schema::hasColumns('departments', ['id', 'name', 'capital', 'created_at', 'updated_at']));
        $this->assertTrue(Schema::hasColumns('cities', ['id', 'department_id', 'name', 'population', 'created_at', 'updated_at']));
        $this->assertTrue(Schema::hasColumns('neighborhoods', ['id', 'city_id', 'name', 'created_at', 'updated_at']));
    }

    public function test_rolling_back_drops_every_table_even_with_data(): void
    {
        $this->seedRegions();

        $this->migration()->down();

        foreach (['neighborhoods', 'cities', 'departments'] as $table) {
            $this->assertFalse(Schema::hasTable($table), "{$table} was not dropped.");
        }
    }
}
