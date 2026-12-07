<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

/**
 * Administration → Configuration → « Aperçu des espaces ».
 *
 * Liens vers les pages de chaque espace (site public, espace membre, éditeur) pour que
 * l'administrateur vérifie leur apparence. Les pages s'ouvrent dans un nouvel onglet,
 * avec le compte de l'administrateur. Une route absente est simplement ignorée.
 */
class AreaPreviewController extends Controller
{
    /** Espaces : titre, icône, couleur (public|member|editor), description, liens [libellé, nom de route] */
    public const AREAS = [
        'public' => [
            'title' => 'Site public',
            'icon' => 'fa-globe',
            'class' => 'public',
            'text' => 'Ce que voient tous les visiteurs du site, connectés ou non.',
            'links' => [
                ['Accueil', 'home'],
                ['Articles', 'public.index'],
                ['Catégories d\'articles', 'public.categories.index'],
                ['Fiches', 'public.fiches.index'],
                ['Exercices', 'exercices.index'],
                ['Séances', 'public.workouts.index'],
                ['Plans d\'entraînement', 'plans.index'],
                ['Vidéos', 'public.videos.index'],
                ['Ebooks', 'ebook.index'],
                ['Catalogue de formation', 'public.catalogue.index'],
                ['Outils', 'tools.index'],
                ['Anatomie', 'anatomy.index'],
                ['Équipements', 'equipements.index'],
                ['Fonctionnalités', 'features'],
                ['Plans d\'inscription', 'pricing'],
                ['Guide d\'utilisation', 'guide'],
                ['Guide des carnets', 'guidecarnet'],
                ['Guide de planification', 'guideplanif'],
                ['À propos', 'about'],
                ['Contact', 'contact'],
                ['Recherche', 'search'],
                ['Mentions légales', 'legal'],
                ['Confidentialité', 'privacy'],
                ['Cookies', 'cookies'],
                ['Accessibilité', 'accessibility'],
            ],
        ],
        'member' => [
            'title' => 'Espace membre',
            'icon' => 'fa-swimmer',
            'class' => 'member',
            'text' => 'Membres inscrits (visiteurs et premium) : carnets, calendrier, entraînements.',
            'links' => [
                ['Tableau de bord', 'user.dashboard'],
                ['Mon profil', 'user.profile.edit'],
                ['Mes carnets', 'user.notebooks.index'],
                ['Mon calendrier', 'user.calendar.index'],
                ['Planifier une activité', 'user.calendar.create'],
                ['Mes entraînements', 'user.training.index'],
                ['Mes plans', 'user.training.mes-plans'],
                ['Tarifs et paiement', 'payments.index'],
                ['Historique des paiements', 'payments.history'],
            ],
        ],
        'editor' => [
            'title' => 'Espace éditeur',
            'icon' => 'fa-pen-nib',
            'class' => 'editor',
            'text' => 'Rédacteurs : mêmes pages que l\'administration, avec un menu réduit à leurs rubriques.',
            'links' => [
                ['Articles', 'admin.posts.index'],
                ['Nouvel article', 'admin.posts.create'],
                ['Fiches', 'admin.fiches.index'],
                ['Séances', 'admin.workouts.index'],
                ['Catalogue : unités', 'admin.catalogue-units.index'],
                ['Vidéos', 'admin.videos.index'],
                ['Téléchargements', 'admin.downloadables.index'],
                ['Ebooks', 'admin.ebook-files.index'],
                ['Mon profil', 'admin.profile.show'],
            ],
        ],
    ];

    public function __invoke(): View
    {
        // Réservé aux administrateurs
        if (!auth()->user()->hasRole('admin')) {
            abort(403, 'Accès non autorisé');
        }

        $areas = [];

        foreach (self::AREAS as $key => $area) {
            $links = [];

            foreach ($area['links'] as [$label, $route]) {
                if (Route::has($route)) {
                    $url = route($route);
                    $links[] = ['label' => $label, 'url' => $url, 'path' => '/' . ltrim(parse_url($url, PHP_URL_PATH) ?? '', '/')];
                }
            }

            if ($links) {
                $areas[$key] = ['links' => $links] + $area;
            }
        }

        return view('admin.area-preview', compact('areas'));
    }
}
