<?php

namespace Tests\Feature;

use App\Mail\BackupFailedMail;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

/**
 * Vérifie la sauvegarde automatique (lot 8). Le dump est simulé : aucune base réelle n'est lue.
 */
class BackupDatabaseTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = storage_path('framework/testing/backups');
        File::deleteDirectory($this->directory);

        config([
            'backup.path' => $this->directory,
            'backup.retention_days' => 14,
            'backup.alert_email' => 'alerte@example.com',
        ]);

        Mail::fake();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    /**
     * Simule mysqldump : écrit le fichier demandé dans la commande
     */
    private function fakeDump(string $content): void
    {
        Process::fake(function (PendingProcess $process) use ($content) {
            preg_match("/> '([^']+)'$/", $process->command, $matches);
            file_put_contents($matches[1], $content);

            return Process::result();
        });
    }

    public function test_une_sauvegarde_compressee_est_creee(): void
    {
        $this->fakeDump("CREATE TABLE test (id int);\n-- Dump completed on 2026-12-06\n");

        $this->artisan('backup:database')->assertSuccessful();

        $files = File::glob($this->directory . '/backup_*.sql.gz');
        $this->assertCount(1, $files);
        $this->assertStringContainsString('CREATE TABLE test', gzdecode(file_get_contents($files[0])));

        // Le .sql intermédiaire et le fichier d'identifiants sont supprimés
        $this->assertCount(0, File::glob($this->directory . '/*.sql'));
        $this->assertCount(0, File::glob(storage_path('app/.backup-*.cnf')));

        Mail::assertNothingSent();
    }

    public function test_un_echec_du_dump_envoie_une_alerte(): void
    {
        Process::fake(fn () => Process::result(errorOutput: 'Access denied', exitCode: 2));

        $this->artisan('backup:database')->assertFailed();

        $this->assertCount(0, File::glob($this->directory . '/backup_*'));
        Mail::assertSent(BackupFailedMail::class, fn ($mail) => $mail->hasTo('alerte@example.com')
            && str_contains($mail->errorMessage, 'Access denied'));
    }

    public function test_un_dump_incomplet_est_refuse(): void
    {
        $this->fakeDump("CREATE TABLE test (id int);\n");

        $this->artisan('backup:database')->assertFailed();

        $this->assertCount(0, File::glob($this->directory . '/backup_*'));
        Mail::assertSent(BackupFailedMail::class);
    }

    public function test_les_sauvegardes_de_plus_de_14_jours_sont_supprimees(): void
    {
        File::ensureDirectoryExists($this->directory);

        $ancienne = $this->directory . '/backup_2026-11-01_023000.sql.gz';
        $recente = $this->directory . '/backup_2026-12-01_023000.sql.gz';
        $autre = $this->directory . '/notes.txt';

        foreach ([$ancienne, $recente, $autre] as $file) {
            file_put_contents($file, 'x');
        }

        touch($ancienne, now()->subDays(20)->getTimestamp());
        touch($recente, now()->subDays(5)->getTimestamp());
        touch($autre, now()->subDays(30)->getTimestamp());

        $this->fakeDump("-- Dump completed on 2026-12-06\n");

        $this->artisan('backup:database')->assertSuccessful();

        $this->assertFileDoesNotExist($ancienne);
        $this->assertFileExists($recente);
        $this->assertFileExists($autre);
    }
}
