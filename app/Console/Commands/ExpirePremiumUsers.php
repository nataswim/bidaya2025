<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ExpirePremiumUsers extends Command
{
    protected $signature = 'premium:expire';

    protected $description = "Repasse en visiteur les comptes premium dont la date de fin est dépassée";

    public function handle(): int
    {
        $premiumRole = Role::where('slug', 'user')->first();
        $visitorRole = Role::where('slug', 'visitor')->first();

        if (!$premiumRole || !$visitorRole) {
            $this->error('Rôles "user" ou "visitor" introuvables.');
            return self::FAILURE;
        }

        // Uniquement les comptes avec une date de fin : les premiums sans date ne sont jamais touchés
        $count = User::where('role_id', $premiumRole->id)
            ->whereNotNull('premium_until')
            ->where('premium_until', '<', now())
            ->update(['role_id' => $visitorRole->id]);

        if ($count > 0) {
            Log::info("premium:expire : {$count} compte(s) repassé(s) en visiteur");
        }

        $this->info("{$count} compte(s) expiré(s).");

        return self::SUCCESS;
    }
}
