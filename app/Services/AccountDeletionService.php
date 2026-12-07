<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Suppression d'un compte membre (RGPD).
 *
 * - Les contenus personnels sont supprimés : carnets, calendrier, plans suivis, sessions.
 * - Le compte est anonymisé plutôt que supprimé : les paiements (comptabilité), les médias et les ebooks
 *   qu'il a envoyés restent rattachés à un compte sans aucune donnée personnelle ni rôle.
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

            // Anonymisation du compte : plus aucune donnée personnelle, connexion impossible
            $user->forceFill([
                'name' => 'Compte supprimé',
                'email' => "supprime-{$user->id}@nataswim.invalid",
                'username' => null,
                'first_name' => null,
                'last_name' => null,
                'avatar' => null,
                'bio' => null,
                'phone' => null,
                'country' => null,
                'city' => null,
                'date_of_birth' => null,
                'preferences' => null,
                'last_login_ip' => null,
                'email_verified_at' => null,
                'premium_until' => null,
                'remember_token' => null,
                'password' => Hash::make(Str::random(64)),
                'status' => 'deleted',
                'role_id' => null,
            ])->save();
        });
    }
}
