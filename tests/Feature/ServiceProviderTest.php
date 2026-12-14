<?php

namespace Paraguay\Regions\Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\ServiceProvider;
use Paraguay\Regions\Models\City;
use Paraguay\Regions\RegionsServiceProvider;
use Paraguay\Regions\Tests\TestCase;
use ReflectionProperty;

class ServiceProviderTest extends TestCase
{
    public function test_it_merges_the_default_config(): void
    {
        $this->assertSame('cities', config('paraguay-regions.table_names.cities'));
        $this->assertSame(City::class, config('paraguay-regions.models.city'));
    }

    public function test_it_registers_the_seed_command(): void
    {
        $this->assertArrayHasKey('paraguay-regions:seed', Artisan::all());
    }

    public function test_publish_tags_point_to_package_files(): void
    {
        foreach (['paraguay-regions-config', 'paraguay-regions-migrations', 'paraguay-regions-data'] as $tag) {
            $paths = ServiceProvider::pathsToPublish(RegionsServiceProvider::class, $tag);

            $this->assertNotEmpty($paths, "Nothing to publish for {$tag}.");

            foreach (array_keys($paths) as $source) {
                $this->assertFileExists($source);
            }
        }
    }

    public function test_it_publishes_the_config(): void
    {
        $this->temporaryFiles[] = config_path('paraguay-regions.php');

        $this->artisan('vendor:publish', ['--tag' => 'paraguay-regions-config'])->assertSuccessful();

        $this->assertFileEquals(__DIR__.'/../../config/paraguay-regions.php', config_path('paraguay-regions.php'));
    }

    public function test_it_publishes_the_migrations_in_order_with_the_publish_date(): void
    {
        $this->artisan('vendor:publish', ['--tag' => 'paraguay-regions-migrations'])->assertSuccessful();

        $published = $this->publishedMigrations();
        $this->temporaryFiles = array_merge($this->temporaryFiles, $published);

        $this->assertCount(count(RegionsServiceProvider::MIGRATIONS), $published);

        foreach (RegionsServiceProvider::MIGRATIONS as $index => $file) {
            $this->assertSame(now()->format('Y_m_d'), substr(basename($published[$index]), 0, 10));
            $this->assertSame(substr($file, 18), substr(basename($published[$index]), 18));
            $this->assertFileEquals(__DIR__.'/../../database/migrations/'.$file, $published[$index]);
        }
    }

    public function test_it_does_not_publish_a_migration_twice(): void
    {
        $this->writeTemporaryFile(
            database_path('migrations/2024_01_01_000000_'.RegionsServiceProvider::MIGRATION_NAME),
            "<?php\n"
        );

        $this->forgetPublishablePaths();
        (new RegionsServiceProvider($this->app))->boot();

        $paths = ServiceProvider::pathsToPublish(RegionsServiceProvider::class, 'paraguay-regions-migrations');

        $this->assertCount(1, $paths, 'Only the migrations missing from the application are published.');
        $this->assertStringEndsWith('add_codes_to_paraguay_regions_tables.php', array_key_first($paths));
        $this->assertNotEmpty(ServiceProvider::pathsToPublish(RegionsServiceProvider::class, 'paraguay-regions-config'));
        $this->assertNotEmpty(ServiceProvider::pathsToPublish(RegionsServiceProvider::class, 'paraguay-regions-data'));
    }

    public function test_it_registers_the_install_command(): void
    {
        $this->assertArrayHasKey('paraguay-regions:install', Artisan::all());
    }

    public function test_it_publishes_the_data(): void
    {
        $this->artisan('vendor:publish', ['--tag' => 'paraguay-regions-data'])->assertSuccessful();

        foreach (['departments', 'cities', 'neighborhoods'] as $name) {
            $this->temporaryFiles[] = database_path("data/json/{$name}.json");

            $this->assertFileEquals(
                __DIR__."/../../database/data/json/{$name}.json",
                database_path("data/json/{$name}.json")
            );
        }
    }

    /**
     * Get the copies of the package migration in the application.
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
     * Clear the publishable paths registered when the application booted, as a fresh
     * "php artisan" process would start with none.
     *
     * @return void
     */
    protected function forgetPublishablePaths(): void
    {
        foreach (['publishes', 'publishGroups'] as $property) {
            (new ReflectionProperty(ServiceProvider::class, $property))->setValue(null, []);
        }
    }
}
