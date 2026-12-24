<?php

namespace App\Console\Commands;

use App\Services\AuditLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Throwable;
use ZipArchive;

class SecurityBackupDaily extends Command
{
    protected $signature = 'security:backup-daily {--force : Exécuter même si désactivé}';

    protected $description = 'Sauvegarde quotidienne de la base et des fichiers applicatifs';

    public function handle(AuditLogger $audit): int
    {
        if (! config('security.backup.enabled') && ! $this->option('force')) {
            $this->warn('Sauvegardes désactivées (SECURITY_BACKUP_ENABLED=false).');

            return self::SUCCESS;
        }

        $basePath = rtrim((string) config('security.backup.path'), '/');
        File::ensureDirectoryExists($basePath);

        $stamp = now()->format('Y-m-d_His');
        $workDir = $basePath.'/tmp_'.$stamp;
        File::ensureDirectoryExists($workDir);

        try {
            $this->backupDatabase($workDir);
            if (config('security.backup.include_storage')) {
                $this->backupStorage($workDir);
            }

            $archive = $basePath.'/backup_'.$stamp.'.zip';
            $this->zipDirectory($workDir, $archive);
            File::deleteDirectory($workDir);

            $this->pruneOldBackups($basePath);
            $audit->log('backup.created', null, null, [
                'archive' => basename($archive),
                'bytes' => File::size($archive),
            ], 'Sauvegarde quotidienne créée');

            $this->info('Sauvegarde créée : '.$archive);

            return self::SUCCESS;
        } catch (Throwable $e) {
            if (File::isDirectory($workDir)) {
                File::deleteDirectory($workDir);
            }
            $this->error('Échec de la sauvegarde : '.$e->getMessage());
            report($e);

            return self::FAILURE;
        }
    }

    private function backupDatabase(string $workDir): void
    {
        $connection = config('database.default');
        $driver = config("database.connections.{$connection}.driver");

        if ($driver === 'sqlite') {
            $database = config("database.connections.{$connection}.database");
            if (is_string($database) && File::exists($database)) {
                File::copy($database, $workDir.'/database.sqlite');
            }

            return;
        }

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $host = config("database.connections.{$connection}.host");
            $port = config("database.connections.{$connection}.port");
            $database = config("database.connections.{$connection}.database");
            $username = config("database.connections.{$connection}.username");
            $password = config("database.connections.{$connection}.password");
            $target = $workDir.'/database.sql';

            $command = sprintf(
                'mysqldump --host=%s --port=%s --user=%s %s %s > %s 2>/dev/null',
                escapeshellarg((string) $host),
                escapeshellarg((string) $port),
                escapeshellarg((string) $username),
                $password ? '--password='.escapeshellarg((string) $password) : '',
                escapeshellarg((string) $database),
                escapeshellarg($target),
            );

            exec($command, $output, $code);
            if ($code !== 0 || ! File::exists($target) || File::size($target) === 0) {
                throw new \RuntimeException('mysqldump a échoué (code '.$code.').');
            }

            return;
        }

        $this->warn("Driver {$driver} : dump SQL non automatisé, métadonnées uniquement.");
        File::put($workDir.'/database-meta.json', json_encode([
            'driver' => $driver,
            'connection' => $connection,
            'backed_up_at' => now()->toIso8601String(),
        ], JSON_PRETTY_PRINT));
    }

    private function backupStorage(string $workDir): void
    {
        $source = storage_path('app');
        $target = $workDir.'/storage-app';
        File::ensureDirectoryExists($target);

        foreach (File::directories($source) as $directory) {
            $name = basename($directory);
            if (in_array($name, ['backups', 'public'], true)) {
                continue;
            }
            File::copyDirectory($directory, $target.'/'.$name);
        }

        foreach (File::files($source) as $file) {
            File::copy($file->getPathname(), $target.'/'.$file->getFilename());
        }
    }

    private function zipDirectory(string $source, string $destination): void
    {
        $zip = new ZipArchive;
        if ($zip->open($destination, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Impossible de créer l\'archive ZIP.');
        }

        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($source, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($files as $file) {
            $path = $file->getRealPath();
            $relative = substr($path, strlen($source) + 1);
            if ($file->isDir()) {
                $zip->addEmptyDir($relative);
            } else {
                $zip->addFile($path, $relative);
            }
        }

        $zip->close();
    }

    private function pruneOldBackups(string $basePath): void
    {
        $keepDays = (int) config('security.backup.keep_days', 14);
        if ($keepDays <= 0) {
            return;
        }

        $threshold = now()->subDays($keepDays)->getTimestamp();
        foreach (File::files($basePath) as $file) {
            if (! str_starts_with($file->getFilename(), 'backup_') || $file->getExtension() !== 'zip') {
                continue;
            }
            if ($file->getMTime() < $threshold) {
                File::delete($file->getPathname());
            }
        }
    }
}
