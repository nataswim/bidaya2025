<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Fiche;
use App\Models\Notebook;
use App\Models\Post;
use App\Models\UserPlan;
use App\Models\Video;
use App\Models\Workout;
use App\Support\MemberProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Tableau de bord de l'espace membre : statut du compte, ma semaine, accès rapides, contenus du site, bien démarrer, nouveautés (en bas).
 * Les accès rapides et l'ordre des blocs dépendent du profil (sportif ou entraîneur, voir MemberProfile).
 */
class DashboardController extends Controller
{
    /** Nombre de jours avant la fin du Premium à partir duquel un rappel s'affiche */
    public const PREMIUM_REMINDER_DAYS = 15;

    public function __invoke(Request $request): View
    {
        $user = $request->user();

        // Planification et plans d'entraînement : premium, éditeur, administrateur
        $canPlan = $user->hasRole('user') || $user->hasRole('editor') || $user->hasRole('admin');

        $profile = MemberProfile::of($user);

        return view('user.dashboard', [
            'user' => $user,
            'canPlan' => $canPlan,
            'profile' => $profile,
            'profileLabel' => MemberProfile::label($profile),
            'status' => $this->status($user),
            'onboarding' => $this->onboarding($user, $canPlan),
            'week' => $canPlan ? $this->week($user) : null,
            'tiles' => $this->tiles($canPlan, $profile),
            'news' => $this->news(),
        ]);
    }

    /** Carte de statut du compte */
    private function status($user): array
    {
        $premiumUntil = $user->premium_until;
        $daysLeft = $premiumUntil ? (int) ceil(now()->diffInDays($premiumUntil, false)) : null;

        return [
            'label' => match (true) {
                $user->hasRole('admin') => 'Administrateur',
                $user->hasRole('editor') => 'Éditeur',
                $user->hasRole('user') => 'Membre Premium',
                default => 'Visiteur',
            },
            'isVisitor' => $user->hasRole('visitor'),
            'isPremium' => $user->hasRole('user'),
            'premiumUntil' => $premiumUntil,
            // Rappel de renouvellement : Premium avec une date de fin proche
            'renewSoon' => $user->hasRole('user') && $daysLeft !== null && $daysLeft <= self::PREMIUM_REMINDER_DAYS,
            'daysLeft' => $daysLeft !== null ? max(0, $daysLeft) : null,
            // Paiement reçu mais pas encore validé
            'pendingPayment' => $user->hasRole('visitor')
                ? $user->payments()->where('status', 'completed')->where('admin_status', 'pending')->first()
                : null,
        ];
    }

    /** Carte « Ma semaine » : activités, séances à compléter, plan en cours */
    private function week($user): array
    {
        $weekEvents = Event::forUser($user->id)->thisWeek()->planned()->get();

        return [
            'next' => Event::forUser($user->id)->upcoming()->first(),
            'plannedCount' => $weekEvents->count(),
            'doneCount' => Event::forUser($user->id)->thisWeek()->completed()->count(),
            'toComplete' => Event::forUser($user->id)->needsCompletion()->count(),
            'activePlan' => UserPlan::with('plan')->where('user_id', $user->id)->enCours()->latest('updated_at')->first(),
        ];
    }

    /**
     * Liste « Bien démarrer » : chaque étape se coche toute seule ; la liste disparaît quand tout est fait.
     */
    private function onboarding($user, bool $canPlan): ?array
    {
        $steps = [
            ['label' => 'Compléter mon profil (prénom et nom)', 'route' => 'user.profile.edit',
                'done' => filled($user->first_name) && filled($user->last_name)],
        ];

        if (!$canPlan) {
            // Visiteur : les carnets et la planification demandent le Premium
            $steps[] = ['label' => 'Activer mon accès Premium (carnets, planification, progrès)', 'route' => 'payments.index', 'done' => false];
        } else {
            $steps[] = ['label' => 'Créer mon premier carnet', 'route' => 'user.notebooks.index',
                'done' => Notebook::where('user_id', $user->id)->exists()];
            $steps[] = ['label' => 'Planifier ma première séance', 'route' => 'user.calendar.create',
                'done' => Event::forUser($user->id)->exists()];
            $steps[] = ['label' => 'Compléter une séance réalisée (durée, distance, ressenti)', 'route' => 'user.calendar.index',
                'done' => Event::forUser($user->id)->completed()->exists()];
            $steps[] = ['label' => 'Découvrir un plan d\'entraînement', 'route' => 'user.training.index',
                'done' => UserPlan::where('user_id', $user->id)->exists()];
        }

        $doneCount = collect($steps)->where('done', true)->count();

        if ($doneCount === count($steps)) {
            return null;
        }

        return ['steps' => $steps, 'done' => $doneCount, 'total' => count($steps)];
    }

    /**
     * Les 4 accès rapides selon le profil (les fonctions Premium mènent aux tarifs pour un visiteur)
     */
    private function tiles(bool $canPlan, string $profile): array
    {
        $premium = fn (string $route) => ['route' => $canPlan ? $route : 'payments.index', 'premium' => !$canPlan];

        if ($profile === MemberProfile::COACH) {
            return [
                ['icon' => 'fa-file-alt', 'title' => 'Fiches techniques', 'text' => 'Technique, pédagogie, éducatifs', 'route' => 'public.fiches.index', 'premium' => false],
                ['icon' => 'fa-swimmer', 'title' => 'Séances & plans', 'text' => 'Des séances prêtes à réutiliser', 'route' => 'public.workouts.index', 'premium' => false],
                ['icon' => 'fa-calculator', 'title' => 'Outils', 'text' => 'Calculateurs et outils', 'route' => 'tools.index', 'premium' => false],
                ['icon' => 'fa-download', 'title' => 'Documents & eBooks', 'text' => 'Ressources à télécharger', 'route' => 'ebook.index', 'premium' => false],
            ];
        }

        return [
            ['icon' => 'fa-calendar-plus', 'title' => 'Planifier', 'text' => 'Programmer ou enregistrer une séance'] + $premium('user.calendar.create'),
            ['icon' => 'fa-chart-line', 'title' => 'Mes progrès', 'text' => 'Volumes, régularité, ressenti'] + $premium('user.progress'),
            ['icon' => 'fa-route', 'title' => 'Mes plans', 'text' => 'Suivre un plan d\'entraînement'] + $premium('user.training.index'),
            ['icon' => 'fa-book', 'title' => 'Mes carnets', 'text' => 'Mes contenus sauvegardés'] + $premium('user.notebooks.index'),
        ];
    }

    /** Nombre de publications affichées dans « Nouveautés » */
    public const NEWS_COUNT = 10;

    /**
     * Nouveautés : les 10 dernières publications, articles, fiches, séances et vidéos mélangés, triés par date
     */
    private function news(): array
    {
        $limit = self::NEWS_COUNT;
        $news = collect();

        // Articles publiés
        Post::where('status', 'published')->whereNotNull('published_at')
            ->orderByDesc('published_at')->limit($limit)->get()
            ->each(function ($article) use ($news) {
                $news->push(['type' => 'Article', 'icon' => 'fa-newspaper', 'title' => $this->plain($article->name),
                    'url' => route('public.show', $article), 'date' => $article->published_at]);
            });

        // Fiches techniques publiques publiées
        Fiche::with('category')->where('is_published', true)->where('visibility', 'public')
            ->whereNotNull('published_at')->where('published_at', '<=', now())
            ->orderByDesc('created_at')->limit($limit)->get()
            ->each(function ($fiche) use ($news) {
                if ($fiche->category) {
                    $news->push(['type' => 'Fiche technique', 'icon' => 'fa-file-alt', 'title' => $this->plain($fiche->title),
                        'url' => route('public.fiches.show', [$fiche->category, $fiche]), 'date' => $fiche->created_at]);
                }
            });

        // Séances (rangées dans une catégorie et une section)
        Workout::with('categories.section')->orderByDesc('created_at')->limit($limit)->get()
            ->each(function ($workout) use ($news) {
                $category = $workout->categories->first();
                if ($category && $category->section) {
                    $news->push(['type' => 'Séance', 'icon' => 'fa-swimmer', 'title' => $this->plain($workout->title),
                        'url' => route('public.workouts.show', [$category->section, $category, $workout]), 'date' => $workout->created_at]);
                }
            });

        // Vidéos publiées (mêmes règles que la liste publique des vidéos)
        Video::where('is_published', true)->whereNotNull('published_at')->where('published_at', '<=', now())
            ->whereIn('visibility', ['public', 'authenticated'])
            ->orderByDesc('published_at')->limit($limit)->get()
            ->each(function ($video) use ($news) {
                $news->push(['type' => 'Vidéo', 'icon' => 'fa-circle-play', 'title' => $this->plain($video->title),
                    'url' => route('public.videos.show', $video), 'date' => $video->published_at]);
            });

        return $news->sortByDesc(fn ($item) => $item['date']?->getTimestamp() ?? 0)
            ->take($limit)->values()->all();
    }

    /** Titre sans balises HTML (certains titres en contiennent) */
    private function plain(?string $text): string
    {
        return Str::limit(trim(html_entity_decode(strip_tags((string) $text))), 80);
    }
}
