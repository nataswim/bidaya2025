<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Downloadable;
use App\Models\Exercice;
use App\Models\Fiche;
use App\Models\Payment;
use App\Models\Post;
use App\Models\User;
use App\Models\Video;
use App\Models\Workout;
use App\Support\AdminMenu;

class DashboardController extends Controller
{
    /**
     * Tableau de bord : chiffres clés + accès rapide par rubrique (généré depuis AdminMenu)
     */
    public function __invoke()
    {
        // Réservé aux admins : les autres sont redirigés vers leur espace
        if (!auth()->user()->hasRole('admin')) {
            return redirect()->route('user.dashboard');
        }

        return view('admin.dashboard', [
            'kpis' => $this->kpis(),
            'sections' => $this->sections(),
        ]);
    }

    /**
     * Chiffres clés (membres, ventes, contenus)
     */
    private function kpis(): array
    {
        $startOfMonth = now()->startOfMonth();
        $completed = Payment::where('status', 'completed');

        $euros = fn (int $cents) => number_format($cents / 100, 0, ',', ' ') . ' €';

        return [
            'Membres et ventes' => [
                ['label' => 'Utilisateurs inscrits', 'value' => User::where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 'deleted'))->count(),
                 'line' => User::where('created_at', '>=', $startOfMonth)->count() . ' inscrit(s) ce mois-ci',
                 'route' => 'admin.users.index', 'color' => '#0173b4'],
                ['label' => 'Membres premium', 'value' => User::whereHas('role', fn ($q) => $q->where('slug', 'user'))->count(),
                 'line' => User::where('premium_until', '>', now())->count() . ' avec une date de fin',
                 'route' => 'admin.users.index', 'color' => '#00acc0'],
                ['label' => 'Paiements encaissés', 'value' => $euros((int) (clone $completed)->sum('amount_paid')),
                 'line' => (clone $completed)->count() . ' paiement(s) au total',
                 'route' => 'admin.payments.index', 'color' => '#0f5c78'],
                ['label' => 'Paiements du mois', 'value' => $euros((int) (clone $completed)->where('created_at', '>=', $startOfMonth)->sum('amount_paid')),
                 'line' => (clone $completed)->where('created_at', '>=', $startOfMonth)->count() . ' paiement(s) ce mois-ci',
                 'route' => 'admin.payments.index', 'color' => '#093b4d'],
            ],
            'Contenus' => [
                ['label' => 'Articles publiés', 'value' => Post::where('status', 'published')->count(),
                 'line' => Post::count() . ' au total', 'route' => 'admin.posts.index', 'color' => '#0173b4'],
                ['label' => 'Fiches publiées', 'value' => Fiche::where('is_published', true)->count(),
                 'line' => Fiche::count() . ' au total', 'route' => 'admin.fiches.index', 'color' => '#00acc0'],
                ['label' => 'Séances', 'value' => Workout::count(),
                 'line' => Exercice::where('is_active', true)->count() . ' exercice(s) actif(s)', 'route' => 'admin.workouts.index', 'color' => '#0f5c78'],
                ['label' => 'Vidéos publiées', 'value' => Video::where('is_published', true)->count(),
                 'line' => Downloadable::where('status', 'active')->count() . ' fichier(s) à télécharger', 'route' => 'admin.videos.index', 'color' => '#093b4d'],
            ],
        ];
    }

    /**
     * Accès rapide : une section par rubrique du menu, une carte par entrée
     */
    private function sections(): array
    {
        $sections = [];

        foreach (AdminMenu::build(auth()->user()) as $group) {
            if (!$group['heading']) {
                continue;
            }

            $sections[] = [
                'title' => $group['heading'],
                'cards' => array_map(fn ($item) => [
                    'label' => $item['label'],
                    'icon' => $item['icon'],
                    'url' => $item['url'],
                    'links' => array_slice($item['links'] ?? [], 1),
                ], $group['items']),
            ];
        }

        return $sections;
    }
}
