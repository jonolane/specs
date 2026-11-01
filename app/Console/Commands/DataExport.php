<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Export all app data to a single JSON file on the storage disk (R2 in prod), for importing into a
 * local database with `data:import`. Read-only — it never writes to the app's own tables.
 *
 * User PII is ANONYMIZED on the way out (emails → user{id}@local.test, every password → a shared hash
 * for "password", tokens nulled), so the resulting file is safe even though the disk URL is public.
 *
 *   php artisan data:export
 */
class DataExport extends Command
{
    protected $signature = 'data:export';

    protected $description = 'Export app data to a JSON file on the storage disk (PII anonymized) for local import';

    /** Framework/internal tables we never copy. */
    private array $skip = [
        'migrations', 'password_reset_tokens', 'password_resets', 'sessions',
        'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs',
        'personal_access_tokens', 'telescope_entries', 'telescope_entries_tags', 'telescope_monitoring',
    ];

    public function handle(): int
    {
        $data = [];
        foreach ($this->tableNames() as $table) {
            if (in_array($table, $this->skip, true)) {
                continue;
            }
            $rows = DB::table($table)->get()->map(fn ($r) => (array) $r)->all();
            if ($table === 'users') {
                $rows = $this->anonymizeUsers($rows);
            }
            $data[$table] = $rows;
            $this->line(str_pad($table, 30).count($rows));
        }

        $json = json_encode(
            ['exported_at' => now()->toIso8601String(), 'tables' => $data],
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );

        $disk = config('specs.avatar_disk', 'public');
        $path = 'exports/db-'.now()->format('Ymd-His').'-'.Str::random(10).'.json';
        Storage::disk($disk)->put($path, $json);

        $this->newLine();
        $this->info('Wrote '.number_format(strlen($json)).' bytes → '.$path);
        $this->line('Download URL:');
        $this->line(Storage::disk($disk)->url($path));
        $this->newLine();
        $this->warn('Delete this file after importing (Storage::disk(\''.$disk.'\')->delete(\''.$path.'\')) — the URL is public.');

        return self::SUCCESS;
    }

    private function tableNames(): array
    {
        $driver = DB::connection()->getDriverName();

        return match ($driver) {
            'pgsql'  => DB::table('pg_tables')->where('schemaname', 'public')->orderBy('tablename')->pluck('tablename')->all(),
            'sqlite' => DB::table('sqlite_master')->where('type', 'table')->where('name', 'not like', 'sqlite_%')->pluck('name')->all(),
            default  => DB::connection()->getDoctrineSchemaManager()->listTableNames(),
        };
    }

    /** Strip real credentials/PII so the public export file is safe; every user gets the password "password". */
    private function anonymizeUsers(array $rows): array
    {
        $shared = Hash::make('password');
        $nullable = ['remember_token', 'provider_token', 'provider_refresh_token', 'two_factor_secret', 'two_factor_recovery_codes'];

        return array_map(function ($u) use ($shared, $nullable) {
            if (array_key_exists('email', $u)) {
                $u['email'] = 'user'.$u['id'].'@local.test';
            }
            if (array_key_exists('password', $u)) {
                $u['password'] = $shared;
            }
            foreach ($nullable as $k) {
                if (array_key_exists($k, $u)) {
                    $u[$k] = null;
                }
            }
            return $u;
        }, $rows);
    }
}
