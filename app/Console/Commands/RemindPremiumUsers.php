<?php

namespace App\Console\Commands;

use App\Mail\PremiumEndingMail;
use App\Models\Role;
use App\Models\User;
use App\Services\AppMessageService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Rappel par e-mail aux membres Premium dont l'accès se termine dans 15 jours puis dans 3 jours.
 * Lancée une fois par jour : chaque membre reçoit un seul e-mail par échéance.
 */
class RemindPremiumUsers extends Command
{
    /** Nombre de jours avant la fin auxquels un rappel est envoyé */
    public const REMINDER_DAYS = [15, 3];

    protected $signature = 'premium:remind';

    protected $description = 'Envoie un rappel aux membres Premium dont l\'accès se termine dans 15 ou 3 jours';

    public function handle(AppMessageService $messages): int
    {
        $premiumRole = Role::where('slug', 'user')->first();

        if (!$premiumRole) {
            $this->error('Rôle "user" introuvable.');
            return self::FAILURE;
        }

        $sent = 0;

        foreach (self::REMINDER_DAYS as $days) {
            $users = User::where('role_id', $premiumRole->id)
                ->whereNotNull('premium_until')
                ->whereDate('premium_until', now()->addDays($days)->toDateString())
                ->get();

            foreach ($users as $user) {
                try {
                    Mail::to($user->email)->send(new PremiumEndingMail($user, $days));
                    $sent++;
                } catch (\Throwable $e) {
                    report($e);
                }

                // Même rappel dans l'application (notification + cloche de l'espace membre)
                try {
                    $messages->sendToUsers([$user], 'Votre Premium se termine bientôt',
                        "Votre accès Premium se termine dans {$days} jour(s). Pensez à le renouveler.",
                        route('payments.index'), 'premium');
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        }

        if ($sent > 0) {
            Log::info("premium:remind : {$sent} rappel(s) envoyé(s)");
        }

        $this->info("{$sent} rappel(s) envoyé(s).");

        return self::SUCCESS;
    }
}
