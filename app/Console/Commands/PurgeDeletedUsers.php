<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AccountDeletionService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Efface définitivement les anciens comptes supprimés (« Compte supprimé / supprime-…@nataswim.invalid »,
 * ou comptes mis à la corbeille). Paiements, médias et ebooks sont conservés, détachés du compte.
 * À lancer une fois, après la migration 2026_12_07_160000.
 */
class PurgeDeletedUsers extends Command
{
    protected $signature = 'users:purge-deleted {--dry-run : Affiche seulement le nombre de comptes concernés} {--force : Sans demande de confirmation}';

    protected $description = 'Efface définitivement les anciens comptes supprimés (anonymisés ou à la corbeille)';

    public function handle(AccountDeletionService $deletion): int
    {
        // Sécurité : sans la migration, l'effacement supprimerait aussi les paiements en cascade
        $nullable = collect(DB::select("SHOW COLUMNS FROM payments WHERE Field = 'user_id'"))->first()?->Null === 'YES';
        if (!Schema::hasTable('payments') || !$nullable) {
            $this->error('Lancez d\'abord « php artisan migrate --force » (les paiements doivent pouvoir être conservés).');
            return self::FAILURE;
        }

        $users = User::withTrashed()
            ->where(fn ($q) => $q->where('status', 'deleted')
                ->orWhere('email', 'like', 'supprime-%@nataswim.invalid')
                ->orWhereNotNull('deleted_at'))
            ->get();

        $this->info($users->count() . ' ancien(s) compte(s) supprimé(s) trouvé(s).');

        if ($users->isEmpty() || $this->option('dry-run')) {
            return self::SUCCESS;
        }

        if (!$this->option('force') && !$this->confirm('Les effacer définitivement (paiements, médias et ebooks conservés) ?')) {
            $this->warn('Annulé.');
            return self::SUCCESS;
        }

        foreach ($users as $user) {
            $deletion->delete($user);
        }

        $this->info($users->count() . ' compte(s) effacé(s).');

        return self::SUCCESS;
    }
}
