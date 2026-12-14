<?php

namespace Paraguay\Regions\Tests\Feature;

use Illuminate\Support\Facades\Schema;
use Paraguay\Regions\RegionsServiceProvider;
use Paraguay\Regions\Tests\TestCase;

class MigrationTest extends TestCase
{
    public function test_it_creates_the_tables(): void
    {
        $this->assertTrue(Schema::hasColumns('departments', ['id', 'name', 'capital', 'created_at', 'updated_at']));
        $this->assertTrue(Schema::hasColumns('cities', ['id', 'department_id', 'name', 'population', 'created_at', 'updated_at']));
        $this->assertTrue(Schema::hasColumns('neighborhoods', ['id', 'city_id', 'name', 'created_at', 'updated_at']));
    }

    public function test_it_creates_the_foreign_keys(): void
    {
        $this->assertForeignKey('cities', 'department_id', 'departments');
        $this->assertForeignKey('neighborhoods', 'city_id', 'cities');
    }

    public function test_rolling_back_drops_every_table_even_with_data(): void
    {
        $this->seedRegions();

        $this->migration()->down();

        foreach (['neighborhoods', 'cities', 'departments'] as $table) {
            $this->assertFalse(Schema::hasTable($table), "{$table} was not dropped.");
        }
    }

    /**
     * Load a fresh instance of the package migration.
     *
     * @return \Illuminate\Database\Migrations\Migration
     */
    protected function migration()
    {
        return require __DIR__.'/../../database/migrations/'.RegionsServiceProvider::MIGRATION_FILE;
    }

    /**
     * Assert that a column references another table.
     *
     * @param  string  $table
     * @param  string  $column
     * @param  string  $foreignTable
     * @return void
     */
    protected function assertForeignKey(string $table, string $column, string $foreignTable): void
    {
        $matches = array_filter(
            Schema::getForeignKeys($table),
            fn (array $key) => $key['columns'] === [$column] && $key['foreign_table'] === $foreignTable
        );

        $this->assertCount(1, $matches, "{$table}.{$column} does not reference {$foreignTable}.");
    }
}
