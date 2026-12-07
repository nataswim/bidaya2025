<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\PremiumEndingMail;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

/**
 * Administration → Premiums qui expirent : accès qui se terminent dans les 30 jours
 * et accès terminés depuis moins de 30 jours, pour relancer les membres.
 */
class ExpiringPremiumController extends Controller
{
    public const DAYS = 30;

    public function index(): View
    {
        $this->checkAdminAccess();

        $premiumRoleId = Role::where('slug', 'user')->value('id');

        $expiring = User::where('role_id', $premiumRoleId)
            ->whereNotNull('premium_until')
            ->whereBetween('premium_until', [now(), now()->addDays(self::DAYS)])
            ->orderBy('premium_until')
            ->get();

        // Repassés en visiteur récemment (premium_until dépassé)
        $expired = User::with('role')
            ->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 'deleted'))
            ->whereNotNull('premium_until')
            ->whereBetween('premium_until', [now()->subDays(self::DAYS), now()])
            ->orderByDesc('premium_until')
            ->get();

        return view('admin.premiums.expiring', compact('expiring', 'expired'));
    }

    /**
     * Renvoyer à la main l'e-mail de rappel à un membre
     */
    public function remind(User $user): RedirectResponse
    {
        $this->checkAdminAccess();

        if (!$user->premium_until || blank($user->email)) {
            return back()->with('error', 'Ce membre n\'a pas de date de fin de Premium.');
        }

        $daysLeft = max(0, (int) ceil(now()->diffInDays($user->premium_until, false)));
        Mail::to($user->email)->send(new PremiumEndingMail($user, $daysLeft));

        return back()->with('success', "Rappel envoyé à {$user->email}.");
    }

    private function checkAdminAccess(): void
    {
        if (!auth()->user()?->hasRole('admin')) {
            abort(403, 'Accès réservé aux administrateurs');
        }
    }
}
