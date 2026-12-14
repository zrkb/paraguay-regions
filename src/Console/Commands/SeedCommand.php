<?php

namespace Paraguay\Regions\Console\Commands;

use Closure;
use Illuminate\Console\Command;
use Illuminate\Console\ConfirmableTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Paraguay\Regions\Regions;

class SeedCommand extends Command
{
    use ConfirmableTrait;

    /**
     * Rows per statement; keeps bindings under the SQLite (999) and SQL Server (2100) limits.
     *
     * @var int
     */
    public const CHUNK_SIZE = 100;

    /**
     * Data files to seed, in foreign key order, mapped to their model key.
     *
     * @var array<string, string>
     */
    public const DATASETS = [
        'departments' => 'department',
        'cities' => 'city',
        'neighborhoods' => 'neighborhood',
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
    public function handle(): int
    {
        $this->comment(PHP_EOL.'Paraguay Regions seed started'.PHP_EOL);

        $departments = $this->newModel('departments');
        $connection = $departments->getConnection();

        if (! $connection->getSchemaBuilder()->hasTable($departments->getTable())) {
            $this->error('Regions tables not found. Publish the migration and run "php artisan migrate" first.');

            return self::FAILURE;
        }

        $refresh = (bool) $this->option('refresh');

        if ($refresh && ! $this->confirmToProceed()) {
            return self::FAILURE;
        }

        $data = [];

        foreach (array_keys(self::DATASETS) as $name) {
            $rows = $this->readDataset($name);

            if ($rows === null) {
                return self::FAILURE;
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

        return self::SUCCESS;
    }

    /**
     * Create an instance of the model configured for a dataset.
     *
     * @param  string  $name
     * @return \Illuminate\Database\Eloquent\Model
     */
    protected function newModel(string $name): Model
    {
        $class = Regions::model(self::DATASETS[$name]);

        return new $class;
    }

    /**
     * Delete the regions rows, children first so foreign keys are not violated.
     *
     * @return void
     */
    protected function deleteExistingData(): void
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
     * @param  array<int, array<string, mixed>>  $rows
     * @return void
     */
    protected function upsertRows(Model $model, array $rows): void
    {
        if ($rows === []) {
            return;
        }

        $rows = $this->prepareRows($model, $rows);
        $update = array_values(array_diff(array_keys(reset($rows)), [$model->getKeyName()]));

        $this->withExplicitIds($model, function () use ($model, $rows, $update) {
            foreach (array_chunk($rows, self::CHUNK_SIZE) as $chunk) {
                $model->newQueryWithoutScopes()->upsert($chunk, [$model->getKeyName()], $update);
            }
        });
    }

    /**
     * Fit the rows to the table: add the search slug and leave out the columns the table
     * does not have yet (an application that upgraded without running the new migration).
     *
     * @param  \Illuminate\Database\Eloquent\Model  $model
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    protected function prepareRows(Model $model, array $rows): array
    {
        $columns = array_map('strtolower', $model->getConnection()->getSchemaBuilder()->getColumnListing($model->getTable()));
        $missing = array_values(array_diff(array_keys(reset($rows)), $columns));

        if ($missing !== []) {
            $this->warn('Skipping '.implode(', ', $missing).' for '.$model->getTable().': publish and run the latest migrations to store them.');

            $rows = array_map(fn (array $row) => array_diff_key($row, array_flip($missing)), $rows);
        }

        if (in_array('slug', $columns, true)) {
            $rows = array_map(fn (array $row) => $row + ['slug' => Str::slug((string) $row['name'])], $rows);
        }

        return $rows;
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
    protected function withExplicitIds(Model $model, Closure $callback): void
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
     * @return array<int, array<string, mixed>>|null
     */
    protected function readDataset(string $name): ?array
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
