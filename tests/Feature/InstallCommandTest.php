<?php

namespace Paraguay\Regions\Tests\Feature;

use Illuminate\Support\Facades\Schema;
use Paraguay\Regions\Models\City;
use Paraguay\Regions\Models\Department;
use Paraguay\Regions\RegionsServiceProvider;
use Paraguay\Regions\Tests\TestCase;

class InstallCommandTest extends TestCase
{
    public function test_it_publishes_migrates_and_seeds(): void
    {
        $this->dropPackageTables();

        try {
            $this->artisan('paraguay-regions:install', ['--force' => true])->assertSuccessful();
            $this->trackPublishedFiles();

            $this->assertFileExists(config_path('paraguay-regions.php'));
            $this->assertCount(count(RegionsServiceProvider::MIGRATIONS), $this->publishedMigrations());
            $this->assertSame(count(self::dataset('departments')), Department::count());
            $this->assertSame('0000', City::where('name', 'Asunción')->value('code'));
        } finally {
            // Roll back the published copies, so the package tables are gone before Testbench's own rollback.
            $this->artisan('migrate:rollback', ['--force' => true]);
            $this->trackPublishedFiles();
        }
    }

    public function test_it_stops_before_migrating_when_asked_to(): void
    {
        $this->artisan('paraguay-regions:install')
            ->expectsConfirmation('Run the migrations now? Answer "no" if you want to change the table names in config/paraguay-regions.php first.', 'no')
            ->expectsOutputToContain('when you are ready')
            ->assertSuccessful();

        $this->trackPublishedFiles();

        $this->assertFileExists(config_path('paraguay-regions.php'));
        $this->assertCount(count(RegionsServiceProvider::MIGRATIONS), $this->publishedMigrations());
        $this->assertSame(0, Department::count());
    }

    public function test_it_can_skip_the_seed(): void
    {
        $this->dropPackageTables();

        try {
            $this->artisan('paraguay-regions:install')
                ->expectsConfirmation('Run the migrations now? Answer "no" if you want to change the table names in config/paraguay-regions.php first.', 'yes')
                ->expectsConfirmation('Seed the departments, cities and neighborhoods now?', 'no')
                ->assertSuccessful();

            $this->trackPublishedFiles();

            $this->assertTrue(Schema::hasTable('cities'));
            $this->assertSame(0, City::count());
        } finally {
            $this->artisan('migrate:rollback', ['--force' => true]);
            $this->trackPublishedFiles();
        }
    }

    /**
     * Drop the tables created for the test, so the install command can create them.
     *
     * @return void
     */
    protected function dropPackageTables(): void
    {
        foreach (array_reverse(RegionsServiceProvider::MIGRATIONS) as $file) {
            (require __DIR__.'/../../database/migrations/'.$file)->down();
        }
    }

    /**
     * Get the copies of the package migrations in the application.
     *
     * @return array<int, string>
     */
    protected function publishedMigrations(): array
    {
        $published = [];

        foreach (RegionsServiceProvider::MIGRATIONS as $file) {
            $published = array_merge($published, glob(database_path('migrations/*_'.substr($file, 18))) ?: []);
        }

        return $published;
    }

    /**
     * Delete the published config and migrations when the test ends.
     *
     * @return void
     */
    protected function trackPublishedFiles(): void
    {
        $this->temporaryFiles = array_unique(array_merge(
            $this->temporaryFiles,
            [config_path('paraguay-regions.php')],
            $this->publishedMigrations()
        ));
    }
}
