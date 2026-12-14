<?php

namespace Paraguay\Regions\Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\ServiceProvider;
use Paraguay\Regions\RegionsServiceProvider;
use Paraguay\Regions\Tests\TestCase;
use ReflectionProperty;

class ServiceProviderTest extends TestCase
{
    public function test_it_registers_the_seed_command(): void
    {
        $this->assertArrayHasKey('paraguay-regions:seed', Artisan::all());
    }

    public function test_publish_tags_point_to_package_files(): void
    {
        foreach (['paraguay-regions-migrations', 'paraguay-regions-data'] as $tag) {
            $paths = ServiceProvider::pathsToPublish(RegionsServiceProvider::class, $tag);

            $this->assertNotEmpty($paths, "Nothing to publish for {$tag}.");

            foreach (array_keys($paths) as $source) {
                $this->assertFileExists($source);
            }
        }
    }

    public function test_it_publishes_the_migration_with_a_timestamp(): void
    {
        $this->assertSame(0, $this->runCommand('vendor:publish', ['--tag' => 'paraguay-regions-migrations']));

        $published = glob(database_path('migrations/*'.RegionsServiceProvider::MIGRATION_NAME)) ?: [];
        $this->temporaryFiles = array_merge($this->temporaryFiles, $published);

        $this->assertCount(1, $published);
        $this->assertSame(1, preg_match('/^\d{4}_\d{2}_\d{2}_\d{6}_create_paraguay_regions_tables\.php$/', basename($published[0])));
        $this->assertFileEquals(
            __DIR__.'/../../database/migrations/'.RegionsServiceProvider::MIGRATION_FILE,
            $published[0]
        );
    }

    public function test_it_does_not_publish_the_migration_twice(): void
    {
        $this->writeTemporaryFile(
            database_path('migrations/2024_01_01_000000_'.RegionsServiceProvider::MIGRATION_NAME),
            "<?php\n"
        );

        $this->forgetPublishablePaths();
        (new RegionsServiceProvider($this->app))->boot();

        $this->assertSame([], ServiceProvider::pathsToPublish(RegionsServiceProvider::class, 'paraguay-regions-migrations'));
        $this->assertNotEmpty(ServiceProvider::pathsToPublish(RegionsServiceProvider::class, 'paraguay-regions-data'));
    }

    public function test_it_publishes_the_data(): void
    {
        $this->assertSame(0, $this->runCommand('vendor:publish', ['--tag' => 'paraguay-regions-data']));

        foreach (['departments', 'cities', 'neighborhoods'] as $name) {
            $this->temporaryFiles[] = database_path("data/json/{$name}.json");

            $this->assertFileEquals(
                __DIR__."/../../database/data/json/{$name}.json",
                database_path("data/json/{$name}.json")
            );
        }
    }

    /**
     * Clear the publishable paths registered when the application booted, as a fresh
     * "php artisan" process would start with none.
     *
     * @return void
     */
    protected function forgetPublishablePaths()
    {
        foreach (['publishes', 'publishGroups'] as $name) {
            $property = new ReflectionProperty(ServiceProvider::class, $name);

            if (PHP_VERSION_ID < 80100) {
                $property->setAccessible(true);
            }

            $property->setValue(null, []);
        }
    }
}
