<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Countries;
use Illuminate\View\View;

/**
 * Administration → Utilisateurs → Statistiques : inscriptions, âges, pays, derniers inscrits et connectés
 */
class UserStatisticsController extends Controller
{
    /** Tranches d'âge de 10 ans : [libellé, âge min, âge max] */
    public const AGE_GROUPS = [
        ['Moins de 20 ans', 0, 19],
        ['20 à 29 ans', 20, 29],
        ['30 à 39 ans', 30, 39],
        ['40 à 49 ans', 40, 49],
        ['50 à 59 ans', 50, 59],
        ['60 à 69 ans', 60, 69],
        ['70 ans et plus', 70, 200],
    ];

    public function index(): View
    {
        if (!auth()->user()?->hasRole('admin')) {
            abort(403, 'Accès réservé aux administrateurs');
        }

        return view('admin.users.statistics', [
            'registrations' => [
                'week' => User::where('created_at', '>=', now()->startOfWeek())->count(),
                'month' => User::where('created_at', '>=', now()->startOfMonth())->count(),
                'year' => User::where('created_at', '>=', now()->startOfYear())->count(),
                'total' => User::count(),
            ],
            'ages' => $this->ages(),
            'countries' => $this->countries(),
            'latestRegistered' => User::with('role')->latest()->limit(5)->get(),
            'latestLogins' => User::with('role')->whereNotNull('last_login_at')->orderByDesc('last_login_at')->limit(5)->get(),
        ]);
    }

    /** Nombre de membres par tranche d'âge (date de naissance) */
    private function ages(): array
    {
        $ages = User::whereNotNull('date_of_birth')
            ->selectRaw('TIMESTAMPDIFF(YEAR, date_of_birth, CURDATE()) as age')
            ->pluck('age');

        $groups = array_map(fn ($g) => [
            'label' => $g[0],
            'count' => $ages->filter(fn ($age) => $age >= $g[1] && $age <= $g[2])->count(),
        ], self::AGE_GROUPS);

        $groups[] = ['label' => 'Non renseigné', 'count' => User::whereNull('date_of_birth')->count()];

        return $groups;
    }

    /** Nombre de membres par pays (du plus représenté au moins représenté) */
    private function countries(): array
    {
        return User::selectRaw('country, COUNT(*) as total')
            ->groupBy('country')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => [
                'name' => $row->country ? Countries::name($row->country) : 'Non renseigné',
                'count' => (int) $row->total,
            ])
            ->all();
    }
}
