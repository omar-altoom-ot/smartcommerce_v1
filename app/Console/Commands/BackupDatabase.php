<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

class BackupDatabase extends Command
{
    protected $signature = 'smartcommerce:backup-database';

    protected $description = 'Create a verified, non-destructive MySQL dump before catalog migrations';

    public function handle(): int
    {
        $connection = config('database.default');
        $config = config("database.connections.{$connection}");
        if ($connection !== 'mysql' || ! is_array($config) || empty($config['database'])) {
            $this->error('A configured MySQL database is required.');
            return self::FAILURE;
        }

        DB::connection()->getPdo();
        $database = $config['database'];
        $tables = DB::select('SELECT table_name FROM information_schema.tables WHERE table_schema = ? AND table_type = ?', [$database, 'BASE TABLE']);
        if (count($tables) < 1) {
            $this->error('The configured database has no tables.');
            return self::FAILURE;
        }

        $directory = storage_path('app/private/backups');
        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            $this->error('Could not create the backup directory.');
            return self::FAILURE;
        }

        $path = $directory.'/'.date('Ymd-His').'-'.bin2hex(random_bytes(4)).'.sql';
        $wampBinary = 'C:\\wamp64\\bin\\mysql\\mysql8.4.7\\bin\\mysqldump.exe';
        $binary = env('MYSQLDUMP_BINARY', PHP_OS_FAMILY === 'Windows' && is_file($wampBinary) ? $wampBinary : 'mysqldump');
        $command = [
            $binary,
            '--host='.$config['host'],
            '--port='.(string) ($config['port'] ?? 3306),
            '--user='.$config['username'],
            '--single-transaction',
            '--routines',
            '--triggers',
            '--no-tablespaces',
            '--set-gtid-purged=OFF',
            '--result-file='.$path,
            $database,
        ];
        $process = new Process($command, base_path(), ['MYSQL_PWD' => (string) ($config['password'] ?? '')]);
        $process->setTimeout(300);
        $process->run();

        $contents = is_file($path) ? file_get_contents($path) : false;
        if (! $process->isSuccessful() || ! is_string($contents) || strlen($contents) < 100 || ! str_contains($contents, '-- Dump completed on')) {
            if (is_file($path)) {
                unlink($path);
            }
            $this->error('The dump failed verification: '.$process->getErrorOutput());
            return self::FAILURE;
        }

        $this->info('Verified dump: '.$path);
        $this->line('Bytes: '.strlen($contents).'; tables: '.count($tables).'; SHA-256: '.hash('sha256', $contents));
        return self::SUCCESS;
    }
}
