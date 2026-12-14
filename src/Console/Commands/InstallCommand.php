<?php

namespace Paraguay\Regions\Console\Commands;

use Illuminate\Console\Command;

class InstallCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'paraguay-regions:install
                            {--force : Run the migrations and the seed without asking (also in production)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Publish the config and migrations, run the migrations and seed the Paraguay regions';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        $force = (bool) $this->option('force');

        $this->call('vendor:publish', ['--tag' => 'paraguay-regions-config']);
        $this->call('vendor:publish', ['--tag' => 'paraguay-regions-migrations']);

        if (! $force && ! $this->confirm('Run the migrations now? Answer "no" if you want to change the table names in config/paraguay-regions.php first.', true)) {
            $this->line('Run "php artisan migrate" and "php artisan paraguay-regions:seed" when you are ready.');

            return self::SUCCESS;
        }

        if ($this->call('migrate', ['--force' => $force]) !== self::SUCCESS) {
            return self::FAILURE;
        }

        if (! $force && ! $this->confirm('Seed the departments, cities and neighborhoods now?', true)) {
            return self::SUCCESS;
        }

        return $this->call('paraguay-regions:seed', ['--force' => $force]);
    }
}
