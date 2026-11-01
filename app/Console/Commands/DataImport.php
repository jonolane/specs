<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Import a `data:export` JSON into the LOCAL database (prod → local only). Refuses to run in production.
 * Wipes and reloads every table present in the file, then fixes sequences. FK order is sidestepped by
 * disabling constraint triggers for the load (requires a superuser — Postgres.app's local user is one).
 *
 *   php artisan data:import https://…/exports/db-….json
 *   php artisan data:import storage/db-dump.json
 */
class DataImport extends Command
{
    protected $signature = 'data:import {source : URL or local file path to the export JSON}';

    protected $description = 'Import a data:export JSON into the local database (prod → local only)';

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('Refusing to run in production. This is a local-only import.');
            return self::FAILURE;
        }

        $source = $this->argument('source');
        $this->info('Reading '.$source);
        $json = Str::startsWith($source, ['http://', 'https://'])
            ? Http::timeout(120)->get($source)->body()
            : @file_get_contents($source);

        if (! $json) {
            $this->error('Could not read the source.');
            return self::FAILURE;
        }

        $payload = json_decode($json, true);
        $tables = $payload['tables'] ?? null;
        if (! is_array($tables) || ! $tables) {
            $this->error('No tables found in the payload.');
            return self::FAILURE;
        }

        $driver = DB::connection()->getDriverName();
        $pg = $driver === 'pgsql';
        if (! $pg) {
            $this->warn("Local driver is {$driver}; this importer is tuned for pgsql and may need FK handling.");
        }

        DB::transaction(function () use ($tables, $pg) {
            if ($pg) {
                DB::statement('SET session_replication_role = replica;'); // disable FK triggers for the load
            }

            foreach (array_keys($tables) as $table) {
                if (Schema::hasTable($table)) {
                    DB::table($table)->delete();
                }
            }

            foreach ($tables as $table => $rows) {
                if (! Schema::hasTable($table)) {
                    $this->warn('skip (no local table): '.$table);
                    continue;
                }
                foreach (array_chunk($rows, 500) as $chunk) {
                    DB::table($table)->insert($chunk);
                }
                $this->line(str_pad($table, 30).count($rows));
            }

            if ($pg) {
                DB::statement('SET session_replication_role = default;');
            }
        });

        if ($pg) {
            $this->resetSequences(array_keys($tables));
        }

        $this->newLine();
        $this->info('Import complete. Every imported user logs in with password: "password".');
        $this->line('(emails were anonymized to user{id}@local.test)');

        return self::SUCCESS;
    }

    /** After inserting explicit ids, bump each table's id sequence past its max so new inserts don't collide. */
    private function resetSequences(array $tables): void
    {
        foreach ($tables as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'id')) {
                continue;
            }
            $seq = DB::selectOne('SELECT pg_get_serial_sequence(?, ?) AS seq', [$table, 'id'])->seq ?? null;
            if (! $seq) {
                continue;
            }
            $max = (int) (DB::table($table)->max('id') ?? 0);
            DB::statement('SELECT setval(?, ?, true)', [$seq, max($max, 1)]);
        }
    }
}
