<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * Menu de gauche de l'administration (et accès rapide du tableau de bord).
 *
 * Structure : rubriques (titre facultatif) → entrées.
 *   - lien direct      : ['label', 'icon', 'route', 'active' => [motifs], 'roles' => [...]]
 *   - entrée dépliante : ['label', 'icon', 'roles' => [...], 'links' => [liens…]]
 * Rôles par défaut : admin. Les liens dont la route n'existe pas sont ignorés ;
 * une entrée ou une rubrique vide disparaît (un éditeur ne voit que ses rubriques).
 */
class AdminMenu
{
    private const ADMIN = ['admin'];
    private const ADMIN_EDITOR = ['admin', 'editor'];

    public static function definition(): array
    {
        return [
            ['heading' => null, 'items' => [
                ['label' => 'Tableau de bord', 'icon' => 'fa-house', 'route' => 'admin.dashboard', 'active' => ['admin.dashboard']],
            ]],

            ['heading' => 'Contenus', 'items' => [
                ['label' => 'Articles', 'icon' => 'fa-newspaper', 'roles' => self::ADMIN_EDITOR, 'links' => [
                    ['label' => 'Liste des articles', 'route' => 'admin.posts.index', 'active' => ['admin.posts.*'], 'roles' => self::ADMIN_EDITOR],
                    ['label' => 'Catégories', 'route' => 'admin.categories.index', 'active' => ['admin.categories.*']],
                    ['label' => 'Tags', 'route' => 'admin.tags.index', 'active' => ['admin.tags.*']],
                ]],
                ['label' => 'Fiches', 'icon' => 'fa-file-alt', 'roles' => self::ADMIN_EDITOR, 'links' => [
                    ['label' => 'Liste des fiches', 'route' => 'admin.fiches.index', 'active' => ['admin.fiches.*'], 'roles' => self::ADMIN_EDITOR],
                    ['label' => 'Catégories', 'route' => 'admin.fiches-categories.index', 'active' => ['admin.fiches-categories.*']],
                    ['label' => 'Sous-catégories', 'route' => 'admin.fiches-sous-categories.index', 'active' => ['admin.fiches-sous-categories.*']],
                ]],
                ['label' => 'Annuaire de liens', 'icon' => 'fa-link', 'links' => [
                    ['label' => 'Liens et propositions', 'route' => 'admin.directory-links.index', 'active' => ['admin.directory-links.*']],
                    ['label' => 'Catégories', 'route' => 'admin.directory-categories.index', 'active' => ['admin.directory-categories.*']],
                    ['label' => 'Sous-catégories', 'route' => 'admin.directory-subcategories.index', 'active' => ['admin.directory-subcategories.*']],
                ]],
                ['label' => 'Boutique', 'icon' => 'fa-bag-shopping', 'links' => [
                    ['label' => 'Produits', 'route' => 'admin.shop-products.index', 'active' => ['admin.shop-products.index', 'admin.shop-products.create', 'admin.shop-products.edit']],
                    ['label' => 'Rechercher sur Amazon', 'route' => 'admin.shop-products.search', 'active' => ['admin.shop-products.search']],
                    ['label' => 'Marques', 'route' => 'admin.shop-brands.index', 'active' => ['admin.shop-brands.*']],
                    ['label' => 'Catégories', 'route' => 'admin.shop-categories.index', 'active' => ['admin.shop-categories.*']],
                    ['label' => 'Sous-catégories', 'route' => 'admin.shop-subcategories.index', 'active' => ['admin.shop-subcategories.*']],
                ]],
            ]],

            ['heading' => 'Entraînement', 'items' => [
                ['label' => 'Séances', 'icon' => 'fa-swimmer', 'roles' => self::ADMIN_EDITOR, 'links' => [
                    ['label' => 'Liste des séances', 'route' => 'admin.workouts.index', 'active' => ['admin.workouts.*'], 'roles' => self::ADMIN_EDITOR],
                    ['label' => 'Sections', 'route' => 'admin.workout-sections.index', 'active' => ['admin.workout-sections.*'], 'roles' => self::ADMIN_EDITOR],
                    ['label' => 'Catégories', 'route' => 'admin.workout-categories.index', 'active' => ['admin.workout-categories.*'], 'roles' => self::ADMIN_EDITOR],
                ]],
                ['label' => 'Exercices', 'icon' => 'fa-dumbbell', 'links' => [
                    ['label' => 'Liste des exercices', 'route' => 'admin.training.exercices.index', 'active' => ['admin.training.exercices.*']],
                    ['label' => 'Catégories', 'route' => 'admin.exercice-categories.index', 'active' => ['admin.exercice-categories.*']],
                    ['label' => 'Sous-catégories', 'route' => 'admin.exercice-sous-categories.index', 'active' => ['admin.exercice-sous-categories.*']],
                ]],
                ['label' => 'Plans d\'entraînement', 'icon' => 'fa-calendar-alt', 'links' => [
                    ['label' => 'Plans', 'route' => 'admin.training.plans.index', 'active' => ['admin.training.plans.*']],
                    ['label' => 'Cycles', 'route' => 'admin.training.cycles.index', 'active' => ['admin.training.cycles.*']],
                    ['label' => 'Séances', 'route' => 'admin.training.seances.index', 'active' => ['admin.training.seances.*']],
                    ['label' => 'Séries', 'route' => 'admin.training.series.index', 'active' => ['admin.training.series.*']],
                ]],
            ]],

            ['heading' => 'Catalogue de formation', 'items' => [
                ['label' => 'Catalogue', 'icon' => 'fa-graduation-cap', 'roles' => self::ADMIN_EDITOR, 'links' => [
                    ['label' => 'Sections', 'route' => 'admin.catalogue-sections.index', 'active' => ['admin.catalogue-sections.*'], 'roles' => self::ADMIN_EDITOR],
                    ['label' => 'Modules', 'route' => 'admin.catalogue-modules.index', 'active' => ['admin.catalogue-modules.*'], 'roles' => self::ADMIN_EDITOR],
                    ['label' => 'Unités', 'route' => 'admin.catalogue-units.index', 'active' => ['admin.catalogue-units.*'], 'roles' => self::ADMIN_EDITOR],
                ]],
            ]],

            ['heading' => 'Multimédia', 'items' => [
                ['label' => 'Vidéos', 'icon' => 'fa-video', 'roles' => self::ADMIN_EDITOR, 'links' => [
                    ['label' => 'Liste des vidéos', 'route' => 'admin.videos.index', 'active' => ['admin.videos.*'], 'roles' => self::ADMIN_EDITOR],
                    ['label' => 'Catégories', 'route' => 'admin.video-categories.index', 'active' => ['admin.video-categories.*'], 'roles' => self::ADMIN_EDITOR],
                ]],
                ['label' => 'Médiathèque', 'icon' => 'fa-image', 'route' => 'admin.media.index', 'active' => ['admin.media.*']],
                ['label' => 'Téléchargements', 'icon' => 'fa-download', 'roles' => self::ADMIN_EDITOR, 'links' => [
                    ['label' => 'Fichiers', 'route' => 'admin.downloadables.index', 'active' => ['admin.downloadables.*'], 'roles' => self::ADMIN_EDITOR],
                    ['label' => 'Catégories', 'route' => 'admin.download-categories.index', 'active' => ['admin.download-categories.*'], 'roles' => self::ADMIN_EDITOR],
                    ['label' => 'Ebooks', 'route' => 'admin.ebook-files.index', 'active' => ['admin.ebook-files.*'], 'roles' => self::ADMIN_EDITOR],
                ]],
            ]],

            ['heading' => 'Membres et ventes', 'items' => [
                ['label' => 'Utilisateurs', 'icon' => 'fa-users', 'route' => 'admin.users.index', 'active' => ['admin.users.index', 'admin.users.show', 'admin.users.create', 'admin.users.edit']],
                ['label' => 'Statistiques membres', 'icon' => 'fa-chart-pie', 'route' => 'admin.users.statistics', 'active' => ['admin.users.statistics']],
                ['label' => 'Paiements', 'icon' => 'fa-credit-card', 'route' => 'admin.payments.index', 'active' => ['admin.payments.*']],
                ['label' => 'Premiums qui expirent', 'icon' => 'fa-hourglass-half', 'route' => 'admin.premiums.expiring', 'active' => ['admin.premiums.*']],
                ['label' => 'Notifications', 'icon' => 'fa-bell', 'route' => 'admin.app-notifications.index', 'active' => ['admin.app-notifications.*']],
            ]],

            ['heading' => 'Configuration', 'items' => [
                ['label' => 'Rôles', 'icon' => 'fa-user-shield', 'route' => 'admin.roles.index', 'active' => ['admin.roles.*']],
                ['label' => 'Bandeaux des rubriques', 'icon' => 'fa-film', 'route' => 'admin.page-heroes.index', 'active' => ['admin.page-heroes.*']],
                ['label' => 'Permissions', 'icon' => 'fa-key', 'route' => 'admin.permissions.index', 'active' => ['admin.permissions.*']],
                ['label' => 'Intelligence artificielle', 'icon' => 'fa-robot', 'route' => 'admin.aitext.settings', 'active' => ['admin.aitext.*']],
                ['label' => 'Sitemap', 'icon' => 'fa-sitemap', 'route' => 'admin.sitemap.index', 'active' => ['admin.sitemap.*']],
                ['label' => 'Aperçu des espaces', 'icon' => 'fa-eye', 'route' => 'admin.area-preview', 'active' => ['admin.area-preview']],
            ]],
        ];
    }

    /**
     * Menu prêt à afficher pour un utilisateur : URL, état actif, entrées autorisées uniquement
     */
    public static function build(?User $user): array
    {
        $groups = [];
        $n = 0;

        foreach (self::definition() as $group) {
            $items = [];

            foreach ($group['items'] as $item) {
                if (!self::allowed($item, $user)) {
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
                        'id' => 'adm-menu-' . (++$n),
                        'label' => $item['label'],
                        'icon' => $item['icon'],
                        'url' => $links[0]['url'],
                        'route' => $links[0]['route'],
                        'links' => $links,
                        'active' => collect($links)->contains('active', true),
                    ];

                    continue;
                }

                if ($link = self::link($item)) {
                    $items[] = $link + ['icon' => $item['icon']];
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

        foreach ($entry['roles'] ?? self::ADMIN as $role) {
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
            'active' => request()->routeIs(...($entry['active'] ?? [$entry['route']])),
        ];
    }
}
