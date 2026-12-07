<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Suppression d'un compte membre (RGPD).
 *
 * - Les contenus personnels sont supprimés : carnets, calendrier, plans suivis, sessions.
 * - Le compte est ensuite réellement effacé de la table users. Les paiements (comptabilité), les médias
 *   et les ebooks sont conservés, détachés du compte (migration 2026_12_07_160000).
 * - Utilisé par le membre (profil) et par l'admin (gestion des utilisateurs).
 */
class AccountDeletionService
{
    public function delete(User $user): void
    {
        DB::transaction(function () use ($user) {
            // Contenus personnels (les éléments des carnets et les liens d'événements suivent en cascade)
            DB::table('notebooks')->where('user_id', $user->id)->delete();
            DB::table('events')->where('user_id', $user->id)->delete();
            DB::table('user_plans')->where('user_id', $user->id)->delete();

            // Traces de connexion et jetons
            DB::table('sessions')->where('user_id', $user->id)->delete();
            // Appareils abonnés aux notifications
            DB::table('push_subscriptions')->where('user_id', $user->id)->delete();
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();

            // Historique de téléchargements conservé pour les statistiques, sans lien avec la personne
            DB::table('download_logs')->where('user_id', $user->id)->update(['user_id' => null]);

            // Effacement réel du compte (la base détache paiements, médias et ebooks, qui sont conservés)
            $user->forceDelete();
        });
    }
}
