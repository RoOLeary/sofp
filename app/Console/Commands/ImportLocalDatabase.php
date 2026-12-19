<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportLocalDatabase extends Command
{
    protected $signature = 'ple:import-local-database
                        {--write : Execute the import}
                        {--reset-cloud : Rebuild the Cloud database}';

    protected $description = 'Import local SQLite records into Laravel Cloud';

    public function handle(): int
    {
        if (!app()->isLocal()) {
            $this->error('This command must be run locally.');

            return self::FAILURE;
        }

        if (!env('CLOUD_DB_HOST') || !env('CLOUD_DB_DATABASE')) {
            $this->error('Cloud database configuration is missing.');

            return self::FAILURE;
        }

        config([
            'database.connections.cloud' => [
                'driver' => 'mysql',
                'host' => env('CLOUD_DB_HOST'),
                'port' => env('CLOUD_DB_PORT', 3306),
                'database' => env('CLOUD_DB_DATABASE'),
                'username' => env('CLOUD_DB_USERNAME'),
                'password' => env('CLOUD_DB_PASSWORD'),
                'charset' => 'utf8mb4',
                'collation' => 'utf8mb4_unicode_ci',
                'prefix' => '',
                'strict' => true,
                'options' => array_filter([
                    \PDO::MYSQL_ATTR_SSL_CA =>
                        env('CLOUD_DB_SSL_CA'),
                ]),
            ],
        ]);

        $source = DB::connection('sqlite');
        $target = DB::connection('cloud');
        if ($this->option('reset-cloud')) {
        $this->warn('Target: ' . $target->getConfig('host'));
        $this->warn('Database: ' . $target->getDatabaseName());

        if (!$this->confirm(
            'Permanently delete all Cloud tables and records?'
        )) {
            return self::FAILURE;
        }

        $result = \Illuminate\Support\Facades\Artisan::call(
            'migrate:fresh',
            [
                '--database' => 'cloud',
                '--force' => true,
            ]
        );

        $this->line(
            \Illuminate\Support\Facades\Artisan::output()
        );

        return $result;
    }

        $tables = [
            'users',
            'event_categories',
            'events',
            'ticket_types',
            'customers',
            'orders',
            'order_items',
            'payments',
            'tickets',
            'refunds',
            'check_ins',
        ];

        $importable = [];

        try {
            // Validate both databases before writing anything.

            foreach ($tables as $table) {
                if (!$source->getSchemaBuilder()->hasTable($table)) {
                    $this->warn("Skipping missing local table: {$table}");

                    continue;
                }

                $count = $source->table($table)->count();

                if (!$target->getSchemaBuilder()->hasTable($table)) {
                    if ($count === 0) {
                        continue;
                    }

                    throw new \RuntimeException(
                        "Cloud table {$table} does not exist."
                    );
                }

                if ($target->table($table)->exists()) {
                    if ($table === 'users') {
                        foreach ($source->table('users')->get() as $user) {
                            $matches = $target->table('users')
                                ->where('id', $user->id)
                                ->where('email', $user->email)
                                ->exists();

                            if (!$matches) {
                                throw new \RuntimeException(
                                    'Local and Cloud user accounts do not match.'
                                );
                            }
                        }

                        $this->warn('Retaining existing Cloud users.');

                        continue;
                    }

                    throw new \RuntimeException(
                        "Cloud table {$table} already contains records."
                    );
                }

                $sourceColumns = $source->getSchemaBuilder()
                    ->getColumnListing($table);

                $targetColumns = $target->getSchemaBuilder()
                    ->getColumnListing($table);

                $missingColumns = array_diff(
                    $sourceColumns,
                    $targetColumns
                );

                if ($count > 0 && !empty($missingColumns)) {
                    throw new \RuntimeException(
                        "Schema mismatch in {$table}: " .
                        implode(', ', $missingColumns)
                    );
                }

                $importable[] = $table;

                $this->info("{$table}: {$count} records");
            }

            // Preview only unless --write is supplied.

            if (!$this->option('write')) {
                $this->info('Preview complete. No records imported.');

                return self::SUCCESS;
            }

            if (!$this->confirm('Import records into Laravel Cloud?')) {
                return self::SUCCESS;
            }

            $target->transaction(function () use (
                $source,
                $target,
                $importable
            ) {
                foreach ($importable as $table) {
                    $source->table($table)
                        ->orderBy('id')
                        ->chunk(200, function ($records) use ($target, $table) {
                            $target->table($table)->insert(
                                $records->map(
                                    fn ($record) => (array) $record
                                )->all()
                            );
                        });

                    $this->info("Imported: {$table}");
                }
            });

            $this->info('Database import completed successfully.');

            return self::SUCCESS;

        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }
}