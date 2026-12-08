<?php

namespace App\Support;

use App\Models\CatalogueSection;
use App\Models\Category;
use App\Models\DownloadCategory;
use App\Models\ExerciceCategory;
use App\Models\FichesCategory;
use App\Models\VideoCategory;
use App\Models\WorkoutSection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

/**
 * Menu du site public : chaque rubrique avec ses catégories, lues automatiquement en base
 * (catégories actives seulement). Mis en cache 10 minutes : une nouvelle catégorie apparaît
 * au plus tard 10 minutes après sa création (ou tout de suite après « php artisan optimize:clear »).
 */
class PublicMenu
{
    public const CACHE_KEY = 'public_menu_v1';
    public const CACHE_MINUTES = 10;

    /** Catégories d'outils (pages fixes) */
    public const TOOL_CATEGORIES = [
        ['Santé & composition corporelle', 'tools.category.health'],
        ['Nutrition & énergie', 'tools.category.nutrition'],
        ['Performance cardiaque', 'tools.category.cardiac'],
        ['Sports aquatiques & natation', 'tools.category.swimming'],
        ['Course à pied & endurance', 'tools.category.running'],
        ['Force & musculation', 'tools.category.strength'],
        ['Outils pratiques', 'tools.category.practical'],
        ['Outils en développement', 'tools.category.development'],
    ];

    /**
     * Rubriques : label, couleurs [fond clair, texte], page principale, motifs de route « active »,
     * catégories [[nom, url], …]. Icône commune à toutes les rubriques : « water » (dans la vue).
     */
    public static function build(): array
    {
        $categories = Cache::remember(self::CACHE_KEY, now()->addMinutes(self::CACHE_MINUTES), fn () => self::categories());

        return [
            ['label' => 'Dossiers', 'colors' => ['#e7f1ff', '#0b5ed7'], 'route' => 'public.index', 'active' => ['public.index', 'public.show', 'public.categor*'], 'items' => $categories['posts']],
            ['label' => 'Fiches', 'colors' => ['#e6f7ef', '#137a4b'], 'route' => 'public.fiches.index', 'active' => ['public.fiches.*'], 'items' => $categories['fiches']],
            ['label' => 'Vidéos', 'colors' => ['#fdeaea', '#b02a37'], 'route' => 'public.videos.index', 'active' => ['public.videos.*'], 'items' => $categories['videos']],
            ['label' => 'Entraînements', 'colors' => ['#e3f6f9', '#00737f'], 'route' => 'public.workouts.index', 'active' => ['public.workouts.*'], 'items' => $categories['workouts']],
            ['label' => 'Ressources', 'colors' => ['#fff3dc', '#975500'], 'route' => 'ebook.index', 'active' => ['ebook.*'], 'items' => $categories['downloads']],
            ['label' => 'Musculation', 'colors' => ['#f1ebfb', '#6a3fb5'], 'route' => 'exercices.index', 'active' => ['exercices.*'], 'items' => $categories['exercices']],
            ['label' => 'Outils', 'colors' => ['#fdebf7', '#9c2276'], 'route' => 'tools.index', 'active' => ['tools.*', 'directory.*'], 'items' => self::tools()],
            ['label' => 'Veille', 'colors' => ['#eef4e0', '#4b6614'], 'route' => 'public.catalogue.index', 'active' => ['public.catalogue.*'], 'items' => $categories['catalogue']],
        ];
    }

    /** Lecture des catégories actives (une requête par rubrique, résultat mis en cache) */
    private static function categories(): array
    {
        $safe = function (callable $query): array {
            try {
                return $query();
            } catch (\Throwable $e) {
                report($e); // une table absente ne doit jamais casser le menu
                return [];
            }
        };

        return [
            'posts' => $safe(fn () => Category::where('status', 'active')->orderBy('order')->orderBy('name')->get(['name', 'slug'])
                ->map(fn ($c) => [$c->name, route('public.category', $c)])->all()),
            'fiches' => $safe(fn () => FichesCategory::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get()
                ->map(fn ($c) => [$c->name, route('public.fiches.category', $c)])->all()),
            'videos' => $safe(fn () => VideoCategory::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get()
                ->map(fn ($c) => [$c->name, route('public.videos.category', $c)])->all()),
            'workouts' => $safe(fn () => WorkoutSection::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get()
                ->map(fn ($s) => [$s->name, route('public.workouts.section', $s)])->all()),
            'downloads' => $safe(fn () => DownloadCategory::where('status', 'active')->orderBy('order')->orderBy('name')->get(['name', 'slug'])
                ->map(fn ($c) => [$c->name, route('ebook.category', $c->slug)])->all()),
            'exercices' => $safe(fn () => ExerciceCategory::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get()
                ->map(fn ($c) => [$c->name, route('exercices.category', $c)])->all()),
            'catalogue' => $safe(fn () => CatalogueSection::where('is_active', true)->orderBy('order')->orderBy('name')->get()
                ->map(fn ($s) => [$s->name, route('public.catalogue.section', $s)])->all()),
        ];
    }

    /** Sous-menu Outils : les 8 catégories d'outils, puis l'annuaire de liens (sans sous-menu propre) */
    private static function tools(): array
    {
        return collect(self::TOOL_CATEGORIES)
            ->push(['Annuaire de liens', 'directory.index'])
            ->filter(fn ($t) => Route::has($t[1]))
            ->map(fn ($t) => [$t[0], route($t[1])])
            ->values()->all();
    }
}
