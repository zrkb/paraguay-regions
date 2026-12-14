<?php

namespace Paraguay\Regions\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Paraguay\Regions\RegionsServiceProvider;

abstract class TestCase extends Orchestra
{
    /**
     * Files created during a test, removed in tearDown.
     *
     * @var array<int, string>
     */
    protected array $temporaryFiles = [];

    /**
     * Get the package service providers.
     *
     * @param  \Illuminate\Foundation\Application  $app
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app)
    {
        return [RegionsServiceProvider::class];
    }

    /**
     * Use the database connection given by DB_CONNECTION (in-memory SQLite by default).
     *
     * @param  \Illuminate\Foundation\Application  $app
     * @return void
     */
    protected function defineEnvironment($app)
    {
        $app['config']->set('database.default', env('DB_CONNECTION', 'testing'));

        // Testbench's skeleton leaves this option commented out; CI's SQL Server uses a self-signed certificate.
        $app['config']->set('database.connections.sqlsrv.trust_server_certificate', (bool) env('DB_TRUST_SERVER_CERTIFICATE', false));
    }

    /**
     * Run the package migration before each test; Testbench rolls it back afterwards.
     *
     * @return void
     */
    protected function defineDatabaseMigrations()
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
    }

    /**
     * Remove the files created by the test.
     *
     * @return void
     */
    protected function tearDown(): void
    {
        // Tests may switch to "production"; the migration rollback must not ask to confirm.
        if ($this->app) {
            $this->app['env'] = 'testing';
        }

        foreach ($this->temporaryFiles as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }

        parent::tearDown();
    }

    /**
     * Run the seed command and assert it succeeded.
     *
     * @return void
     */
    protected function seedRegions(): void
    {
        $this->artisan('paraguay-regions:seed')->assertSuccessful();
    }

    /**
     * Read one of the package datasets.
     *
     * @param  string  $name  departments, cities or neighborhoods
     * @return array<int, array<string, mixed>>
     */
    protected static function dataset(string $name): array
    {
        return json_decode(file_get_contents(__DIR__."/../database/data/json/{$name}.json"), true);
    }

    /**
     * Write a file that is deleted when the test ends.
     *
     * @param  string  $path
     * @param  string  $contents
     * @return void
     */
    protected function writeTemporaryFile(string $path, string $contents): void
    {
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        file_put_contents($path, $contents);

        $this->temporaryFiles[] = $path;
    }
}
