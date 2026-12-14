<?php

namespace Paraguay\Regions\Tests;

use Illuminate\Support\Facades\Artisan;
use Orchestra\Testbench\TestCase as Orchestra;
use Paraguay\Regions\RegionsServiceProvider;

/**
 * Written for PHP 7.3 and PHPUnit 8+ so the suite runs on every supported Laravel version.
 */
abstract class TestCase extends Orchestra
{
    /**
     * Use the real console output, so Artisan::output() works and prompts fall back to
     * their defaults (older Testbench versions otherwise reuse a mocked output).
     *
     * @var bool
     */
    public $mockConsoleOutput = false;

    /**
     * Files created during a test, removed in tearDown.
     *
     * @var array<int, string>
     */
    protected $temporaryFiles = [];

    /**
     * Run the package migration before each test; Testbench rolls it back afterwards.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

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
     * Get the package service providers.
     *
     * @param  \Illuminate\Foundation\Application  $app
     * @return array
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
    protected function getEnvironmentSetUp($app)
    {
        $app['config']->set('database.default', env('DB_CONNECTION', 'testing'));

        // Testbench's skeleton leaves this option commented out; CI's SQL Server uses a self-signed certificate.
        $app['config']->set('database.connections.sqlsrv.trust_server_certificate', (bool) env('DB_TRUST_SERVER_CERTIFICATE', false));
    }

    /**
     * Run an Artisan command without interaction and return its exit code.
     *
     * @param  string  $command
     * @param  array  $parameters
     * @return int
     */
    protected function runCommand($command, array $parameters = [])
    {
        return Artisan::call($command, $parameters + ['--no-interaction' => true]);
    }

    /**
     * Run the seed command and assert it succeeded.
     *
     * @return void
     */
    protected function seedRegions()
    {
        $this->assertSame(0, $this->runCommand('paraguay-regions:seed'), Artisan::output());
    }

    /**
     * Load a fresh instance of the package migration.
     *
     * @return \Illuminate\Database\Migrations\Migration
     */
    protected function migration()
    {
        return require __DIR__.'/../database/migrations/'.RegionsServiceProvider::MIGRATION_FILE;
    }

    /**
     * Read one of the package datasets.
     *
     * @param  string  $name  departments, cities or neighborhoods
     * @return array
     */
    protected static function dataset($name)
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
    protected function writeTemporaryFile($path, $contents)
    {
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        file_put_contents($path, $contents);

        $this->temporaryFiles[] = $path;
    }
}
