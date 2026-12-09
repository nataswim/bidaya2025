<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * Menu de gauche de l'espace membre (même cadre que l'administration, comme dans digisos).
 *
 * Structure : rubriques (titre facultatif) → entrées.
 *   - lien direct      : ['label', 'icon', 'route', 'active' => [motifs], 'roles' => [...]]
 *   - entrée dépliante : ['label', 'icon', 'links' => [liens…]]
 * Sans « roles », l'entrée est visible par tout compte connecté.
 * Avec « teaser » => true, un compte sans le rôle voit quand même l'entrée, verrouillée (cadenas) et menant aux tarifs.
 * Les liens dont la route n'existe pas sont ignorés ; une rubrique vide disparaît.
 */
class MemberMenu
{
    public static function definition(): array
    {
        return [
            ['heading' => null, 'items' => [
                ['label' => 'Tableau de bord', 'icon' => 'fa-house', 'route' => 'user.dashboard', 'active' => ['user.dashboard']],
            ]],

            ['heading' => 'Mon suivi', 'items' => [
                // Planification, progrès, plans et carnets : réservés aux premiums, éditeurs et administrateurs.
                // Un visiteur les voit verrouillés (teaser) : le lien mène aux tarifs.
                ['label' => 'Planification', 'icon' => 'fa-calendar-alt', 'route' => 'user.calendar.index', 'active' => ['user.calendar.*'],
                    'roles' => ['user', 'editor', 'admin'], 'badge' => 'calendar', 'teaser' => true],
                ['label' => 'Mes progrès', 'icon' => 'fa-chart-line', 'route' => 'user.progress', 'active' => ['user.progress'],
                    'roles' => ['user', 'editor', 'admin'], 'teaser' => true],
                ['label' => 'Mes plans d\'entraînement', 'icon' => 'fa-route', 'route' => 'user.training.index', 'active' => ['user.training.*'],
                    'roles' => ['user', 'editor', 'admin'], 'teaser' => true],
                ['label' => 'Carnets', 'icon' => 'fa-book', 'route' => 'user.notebooks.index', 'active' => ['user.notebooks.*'],
                    'roles' => ['user', 'editor', 'admin'], 'teaser' => true],
            ]],

            ['heading' => 'Mon compte', 'items' => [
                ['label' => 'Mon profil', 'icon' => 'fa-user', 'route' => 'user.profile.edit', 'active' => ['user.profile.*']],
                ['label' => 'Messages', 'icon' => 'fa-bell', 'route' => 'user.messages', 'active' => ['user.messages']],
                ['label' => 'Abonnement', 'icon' => 'fa-crown', 'links' => [
                    ['label' => 'Passer Premium', 'route' => 'payments.index', 'active' => ['payments.index'], 'roles' => ['visitor']],
                    ['label' => 'Historique abonnements', 'route' => 'payments.history', 'active' => ['payments.history']],
                ]],
            ]],

            ['heading' => 'Ressources', 'items' => [
                ['label' => 'Contenus du site', 'icon' => 'fa-water', 'links' => [
                    ['label' => 'Accueil site', 'route' => 'home'],
                    ['label' => 'Articles dossiers', 'route' => 'public.index'],
                    ['label' => 'Fiches techniques', 'route' => 'public.fiches.index'],
                    ['label' => 'Vidéos', 'route' => 'public.videos.index'],
                    ['label' => 'Séances & plans', 'route' => 'public.workouts.index'],
                    ['label' => 'Exercices musculation', 'route' => 'exercices.index'],
                    ['label' => 'Documents & eBooks', 'route' => 'ebook.index'],
                    ['label' => 'Outils & calculateurs', 'route' => 'tools.index'],
                ]],
                ['label' => 'Catalogue de formation', 'icon' => 'fa-graduation-cap', 'route' => 'public.catalogue.index'],
                ['label' => 'Guide d\'utilisation', 'icon' => 'fa-circle-question', 'route' => 'guide'],
            ]],
        ];
    }

    /**
     * Menu prêt à afficher pour un membre : URL, état actif, entrées autorisées uniquement
     */
    public static function build(?User $user): array
    {
        $groups = [];
        $n = 0;

        foreach (self::definition() as $group) {
            $items = [];

            foreach ($group['items'] as $item) {
                if (!self::allowed($item, $user)) {
                    // Entrée Premium montrée verrouillée : pas de lien vers la fonction, seulement vers les tarifs
                    if ($user && !empty($item['teaser']) && Route::has('payments.index')) {
                        $items[] = [
                            'label' => $item['label'],
                            'route' => 'payments.index',
                            'url' => route('payments.index'),
                            'active' => false,
                            'icon' => $item['icon'],
                            'badge' => null,
                            'locked' => true,
                        ];
                    }

                    continue;
                }

                if (isset($item['links'])) {
                    $links = array_values(array_filter(array_map(
                        fn ($link) => self::allowed($link, $user) ? self::link($link) : null,
                        $item['links']
                    )));

                    if (!$links) {
                        continue;
                    }

                    $items[] = [
                        'id' => 'mbr-menu-' . (++$n),
                        'label' => $item['label'],
                        'icon' => $item['icon'],
                        'links' => $links,
                        'active' => collect($links)->contains('active', true),
                    ];

                    continue;
                }

                if ($link = self::link($item)) {
                    $items[] = $link + ['icon' => $item['icon'], 'badge' => $item['badge'] ?? null, 'locked' => false];
                }
            }

            if ($items) {
                $groups[] = ['heading' => $group['heading'], 'items' => $items];
            }
        }

        return $groups;
    }

    private static function allowed(array $entry, ?User $user): bool
    {
        if (!$user) {
            return false;
        }

        if (!isset($entry['roles'])) {
            return true;
        }

        foreach ($entry['roles'] as $role) {
            if ($user->hasRole($role)) {
                return true;
            }
        }

        return false;
    }

    private static function link(array $entry): ?array
    {
        if (!Route::has($entry['route'])) {
            return null;
        }

        return [
            'label' => $entry['label'],
            'route' => $entry['route'],
            'url' => route($entry['route']),
            'active' => isset($entry['active']) && request()->routeIs(...$entry['active']),
        ];
    }
}
