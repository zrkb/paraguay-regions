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
    const MIGRATION_FILE = '2019_12_03_000000_create_paraguay_regions_tables.php';

    /**
     * Migration file name without its timestamp prefix.
     *
     * @var string
     */
    const MIGRATION_NAME = 'create_paraguay_regions_tables.php';

    /**
     * Perform post-registration booting of services.
     *
     * @return void
     */
    public function boot()
    {
        if ($this->app->runningInConsole()) {
            $this->publishResources();
            $this->registerCommands();
        }
    }

    /**
     * Register the publishable migration and seed data.
     *
     * @return void
     */
    public function publishResources()
    {
        if (! $this->migrationIsPublished()) {
            $this->publishMigration();
        }

        $this->publishes([
            __DIR__.'/../database/data' => database_path('data'),
        ], 'paraguay-regions-data');
    }

    /**
     * Register the package migration for publishing.
     *
     * Laravel 11+ renames the timestamp to the publish date through publishesMigrations();
     * older versions get the publish date set here.
     *
     * @return void
     */
    protected function publishMigration()
    {
        if (method_exists($this, 'publishesMigrations')) {
            $this->publishesMigrations([
                __DIR__.'/../database/migrations' => database_path('migrations'),
            ], 'paraguay-regions-migrations');

            return;
        }

        $this->publishes([
            __DIR__.'/../database/migrations/'.self::MIGRATION_FILE => database_path('migrations/'.date('Y_m_d_His').'_'.self::MIGRATION_NAME),
        ], 'paraguay-regions-migrations');
    }

    /**
     * Determine whether the migration was already published to the application,
     * so publishing again does not create a duplicate under a new timestamp.
     *
     * @return bool
     */
    protected function migrationIsPublished()
    {
        $files = glob(database_path('migrations/*'.self::MIGRATION_NAME));

        return ! empty($files);
    }

    /**
     * Register the package's Artisan commands.
     *
     * @return void
     */
    public function registerCommands()
    {
        $this->commands([
            Console\Commands\SeedCommand::class,
        ]);
    }
}
