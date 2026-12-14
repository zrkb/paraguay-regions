<?php

namespace Paraguay\Regions;

use Illuminate\Support\ServiceProvider;

class RegionsServiceProvider extends ServiceProvider
{
    /**
     * Migration file shipped with the package (timestamp prefix required by the migrator).
     *
     * @var string
     */
    public const MIGRATION_FILE = '2019_12_03_000000_create_paraguay_regions_tables.php';

    /**
     * Migration file name without its timestamp prefix.
     *
     * @var string
     */
    public const MIGRATION_NAME = 'create_paraguay_regions_tables.php';

    /**
     * Every migration shipped with the package, in the order they must run.
     *
     * @var array<int, string>
     */
    public const MIGRATIONS = [
        self::MIGRATION_FILE,
        '2026_12_15_000000_add_codes_to_paraguay_regions_tables.php',
    ];

    /**
     * Register the package configuration.
     *
     * @return void
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/paraguay-regions.php', 'paraguay-regions');
    }

    /**
     * Perform post-registration booting of services.
     *
     * @return void
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishResources();
            $this->registerCommands();
        }
    }

    /**
     * Register the publishable config, migration and seed data.
     *
     * @return void
     */
    public function publishResources(): void
    {
        $this->publishes([
            __DIR__.'/../config/paraguay-regions.php' => config_path('paraguay-regions.php'),
        ], 'paraguay-regions-config');

        $migrations = [];

        foreach (self::MIGRATIONS as $file) {
            if (! $this->migrationIsPublished(substr($file, 18))) {
                $migrations[__DIR__.'/../database/migrations/'.$file] = database_path('migrations/'.$file);
            }
        }

        if ($migrations !== []) {
            $this->publishesMigrations($migrations, 'paraguay-regions-migrations');
        }

        $this->publishes([
            __DIR__.'/../database/data' => database_path('data'),
        ], 'paraguay-regions-data');
    }

    /**
     * Determine whether a migration was already published to the application,
     * so publishing again does not create a duplicate under a new timestamp.
     *
     * @param  string  $name  The file name without its timestamp prefix.
     * @return bool
     */
    protected function migrationIsPublished(string $name): bool
    {
        return ! empty(glob(database_path('migrations/*'.$name)));
    }

    /**
     * Register the package's Artisan commands.
     *
     * @return void
     */
    public function registerCommands(): void
    {
        $this->commands([
            Console\Commands\InstallCommand::class,
            Console\Commands\SeedCommand::class,
        ]);
    }
}
