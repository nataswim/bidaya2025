<?php

namespace App\Console\Commands;

use App\Mail\BackupFailedMail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Process;
use RuntimeException;

class BackupDatabase extends Command
{
    protected $signature = 'backup:database';

    protected $description = 'Sauvegarde la base de données (lecture seule) en .sql.gz et supprime les anciennes sauvegardes';

    public function handle(): int
    {
        $connection = config('database.connections.' . config('database.default'));
        $directory = rtrim(config('backup.path'), '/');
        $name = 'backup_' . now()->format('Y-m-d_His');
        $sqlPath = "{$directory}/{$name}.sql";
        $gzPath = "{$sqlPath}.gz";

        // Fichier d'identifiants temporaire : le mot de passe n'apparaît jamais dans la commande
        $credentialsPath = storage_path('app/.backup-' . uniqid() . '.cnf');

        try {
            File::ensureDirectoryExists($directory, 0700);

            File::put($credentialsPath, $this->credentials($connection));
            chmod($credentialsPath, 0600);

            $result = Process::timeout(900)->run(sprintf(
                '%s --defaults-extra-file=%s --single-transaction --quick %s > %s',
                escapeshellarg(config('backup.dump_binary')),
                escapeshellarg($credentialsPath),
                escapeshellarg($connection['database']),
                escapeshellarg($sqlPath)
            ));

            if ($result->failed()) {
                throw new RuntimeException('échec du dump : ' . trim($result->errorOutput()));
            }

            if (!$this->dumpIsComplete($sqlPath)) {
                throw new RuntimeException('le fichier de sauvegarde est incomplet');
            }

            $this->compress($sqlPath, $gzPath);
            $deleted = $this->prune($directory);

            $this->info('Sauvegarde créée : ' . $gzPath . ' (' . round(filesize($gzPath) / 1024) . ' Ko)');
            $this->info("{$deleted} ancienne(s) sauvegarde(s) supprimée(s).");

            return self::SUCCESS;
        } catch (\Throwable $e) {
            // Ne pas laisser de fichier partiel
            File::delete([$sqlPath, $gzPath]);

            Log::error('backup:database : ' . $e->getMessage());
            $this->notifyFailure($e->getMessage());
            $this->error('Échec de la sauvegarde : ' . $e->getMessage());

            return self::FAILURE;
        } finally {
            File::delete($credentialsPath);
        }
    }

    /**
     * Contenu du fichier d'identifiants MySQL/MariaDB
     */
    private function credentials(array $connection): string
    {
        $quote = fn ($value) => '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], (string) $value) . '"';

        return "[client]\n"
            . 'user=' . $quote($connection['username']) . "\n"
            . 'password=' . $quote($connection['password']) . "\n"
            . 'host=' . $quote($connection['host']) . "\n"
            . 'port=' . (int) $connection['port'] . "\n";
    }

    /**
     * Un dump complet se termine par « -- Dump completed »
     */
    private function dumpIsComplete(string $path): bool
    {
        if (!is_file($path) || filesize($path) === 0) {
            return false;
        }

        $handle = fopen($path, 'rb');
        fseek($handle, max(0, filesize($path) - 512));
        $end = stream_get_contents($handle);
        fclose($handle);

        return str_contains($end, '-- Dump completed');
    }

    /**
     * Compression en .gz puis suppression du .sql
     */
    private function compress(string $sqlPath, string $gzPath): void
    {
        $in = fopen($sqlPath, 'rb');
        $out = gzopen($gzPath, 'wb6');

        while (!feof($in)) {
            gzwrite($out, fread($in, 1024 * 1024));
        }

        fclose($in);
        gzclose($out);
        File::delete($sqlPath);
    }

    /**
     * Supprime les sauvegardes plus anciennes que la durée de conservation
     */
    private function prune(string $directory): int
    {
        $limit = now()->subDays(config('backup.retention_days'))->getTimestamp();
        $deleted = 0;

        foreach (File::glob("{$directory}/backup_*.sql.gz") as $file) {
            if (filemtime($file) < $limit) {
                File::delete($file);
                $deleted++;
            }
        }

        return $deleted;
    }

    /**
     * Alerte par e-mail ; un échec d'envoi ne doit pas masquer l'erreur d'origine
     */
    private function notifyFailure(string $message): void
    {
        try {
            Mail::to(config('backup.alert_email'))->send(new BackupFailedMail($message));
        } catch (\Throwable $e) {
            Log::error('backup:database : envoi de l\'alerte impossible : ' . $e->getMessage());
        }
    }
}
