<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

/**
 * Daily copy of the whole database, gzipped, in storage/app/private/backups (never public).
 * Keeps the last 14 copies. On alwaysdata: Scheduled tasks > daily > `php artisan kridi:backup`.
 */
#[Signature('kridi:backup {--keep=14 : How many copies to keep}')]
#[Description('Save a gzipped copy of the database in storage/app/private/backups')]
class BackupDatabase extends Command
{
    public function handle(): int
    {
        $dir = storage_path('app/private/backups');
        File::ensureDirectoryExists($dir, 0700);

        $connection = config('database.default');
        $db = config("database.connections.{$connection}");
        $file = $dir.'/kridi-'.now()->format('Ymd-His').'.sql.gz';

        if (in_array($db['driver'], ['mysql', 'mariadb'], true)) {
            $dump = (string) (config('database.connections.'.$connection.'.dump_binary') ?: 'mysqldump');
            // the password goes through the environment, never on the command line (visible in `ps`)
            $result = Process::env(['MYSQL_PWD' => (string) $db['password']])
                ->timeout(600)
                ->run([
                    $dump, '--single-transaction', '--quick', '--routines', '--default-character-set=utf8mb4',
                    '--host='.$db['host'], '--port='.$db['port'], '--user='.$db['username'], $db['database'],
                ]);

            if (! $result->successful()) {
                $this->error('mysqldump failed: '.trim($result->errorOutput()));

                return self::FAILURE;
            }
            file_put_contents($file, gzencode($result->output(), 9));
        } elseif ($db['driver'] === 'sqlite' && is_file($db['database'])) {
            file_put_contents($file, gzencode((string) file_get_contents($db['database']), 9));
        } else {
            $this->error("No backup method for the [{$db['driver']}] driver.");

            return self::FAILURE;
        }
        chmod($file, 0600);

        // keep only the newest copies
        collect(File::glob($dir.'/kridi-*.sql.gz'))->sort()->reverse()
            ->slice(max(1, (int) $this->option('keep')))
            ->each(fn (string $old) => File::delete($old));

        $this->info('Backup saved: '.basename($file).' ('.number_format(filesize($file) / 1024, 1).' KB)');

        return self::SUCCESS;
    }
}
