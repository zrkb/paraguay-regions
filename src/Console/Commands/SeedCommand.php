<?php

namespace Paraguay\Regions\Console\Commands;

use Closure;
use Illuminate\Console\Command;
use Illuminate\Console\ConfirmableTrait;
use Illuminate\Database\Eloquent\Model;
use Paraguay\Regions\Models\City;
use Paraguay\Regions\Models\Department;
use Paraguay\Regions\Models\Neighborhood;

class SeedCommand extends Command
{
    use ConfirmableTrait;

    /**
     * Rows per statement; keeps bindings under the SQLite (999) and SQL Server (2100) limits.
     *
     * @var int
     */
    const CHUNK_SIZE = 100;

    /**
     * Data files to seed, in foreign key order, mapped to their model.
     *
     * @var array<string, string>
     */
    const DATASETS = [
        'departments' => Department::class,
        'cities' => City::class,
        'neighborhoods' => Neighborhood::class,
    ];

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'paraguay-regions:seed
                            {--refresh : Delete all the regions data before seeding}
                            {--force : Force the operation to run when in production}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Seed or update the Paraguay departments, cities and neighborhoods';

    /**
     * Execute the console command.
     *
     * Rows are upserted by id, so running it again updates the existing data
     * (and keeps your foreign keys to it) instead of failing on duplicates.
     *
     * @return int
     */
    public function handle()
    {
        $this->comment(PHP_EOL.'Paraguay Regions seed started'.PHP_EOL);

        $departments = new Department;
        $connection = $departments->getConnection();

        if (! $connection->getSchemaBuilder()->hasTable($departments->getTable())) {
            $this->error('Regions tables not found. Publish the migration and run "php artisan migrate" first.');

            return 1;
        }

        $refresh = (bool) $this->option('refresh');

        if ($refresh && ! $this->confirmToProceed()) {
            return 1;
        }

        $data = [];

        foreach (array_keys(self::DATASETS) as $name) {
            $rows = $this->readDataset($name);

            if ($rows === null) {
                return 1;
            }

            $data[$name] = $rows;
        }

        $connection->transaction(function () use ($data, $refresh) {
            if ($refresh) {
                $this->deleteExistingData();
            }

            foreach ($data as $name => $rows) {
                $this->upsertRows($this->newModel($name), $rows);
                $this->line('→ Seeding '.$name.' ('.count($rows).') ... <info>✔</info>');
            }
        });

        $this->info(PHP_EOL.'Done.');

        return 0;
    }

    /**
     * Create an instance of the model of a dataset.
     *
     * @param  string  $name
     * @return \Illuminate\Database\Eloquent\Model
     */
    protected function newModel($name)
    {
        $class = self::DATASETS[$name];

        return new $class;
    }

    /**
     * Delete the regions rows, children first so foreign keys are not violated.
     *
     * @return void
     */
    protected function deleteExistingData()
    {
        foreach (array_reverse(array_keys(self::DATASETS)) as $name) {
            $this->newModel($name)->newQueryWithoutScopes()->delete();
        }

        $this->line('→ Deleted existing regions data ... <info>✔</info>');
    }

    /**
     * Insert or update the rows of a dataset by id, in chunks.
     *
     * The Eloquent upsert fills created_at on insert and refreshes updated_at.
     *
     * @param  \Illuminate\Database\Eloquent\Model  $model
     * @param  array  $rows
     * @return void
     */
    protected function upsertRows(Model $model, array $rows)
    {
        if ($rows === []) {
            return;
        }

        $update = array_values(array_diff(array_keys(reset($rows)), [$model->getKeyName()]));

        $this->withExplicitIds($model, function () use ($model, $rows, $update) {
            foreach (array_chunk($rows, self::CHUNK_SIZE) as $chunk) {
                $model->newQueryWithoutScopes()->upsert($chunk, [$model->getKeyName()], $update);
            }
        });
    }

    /**
     * Run inserts that set the auto-incrementing id explicitly.
     *
     * SQL Server rejects explicit ids unless IDENTITY_INSERT is on, and PostgreSQL
     * does not move the id sequence forward, so the next row created by the
     * application would collide with a seeded id without the reset below.
     *
     * @param  \Illuminate\Database\Eloquent\Model  $model
     * @param  \Closure  $callback
     * @return void
     */
    protected function withExplicitIds(Model $model, Closure $callback)
    {
        $connection = $model->getConnection();
        $table = $connection->getQueryGrammar()->wrapTable($model->getTable());
        $driver = $connection->getDriverName();

        if ($driver === 'sqlsrv') {
            $connection->unprepared("SET IDENTITY_INSERT {$table} ON");
        }

        try {
            $callback();
        } finally {
            if ($driver === 'sqlsrv') {
                $connection->unprepared("SET IDENTITY_INSERT {$table} OFF");
            }
        }

        if ($driver === 'pgsql') {
            $key = $model->getKeyName();

            $connection->statement(
                "select setval(pg_get_serial_sequence(?, ?), coalesce((select max(\"{$key}\") from {$table}), 0) + 1, false)",
                [$table, $key]
            );
        }
    }

    /**
     * Read a dataset, preferring the copy published to the application's database/data folder.
     *
     * @param  string  $name
     * @return array|null
     */
    protected function readDataset($name)
    {
        $path = database_path("data/json/{$name}.json");

        if (! is_file($path)) {
            $path = __DIR__."/../../../database/data/json/{$name}.json";
        }

        $rows = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

        if (! is_array($rows)) {
            $this->error("Unable to read regions data from {$path}.");

            return null;
        }

        return $rows;
    }
}
