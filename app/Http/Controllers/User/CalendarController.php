<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Workout;
use App\Models\WorkoutSection;
use App\Models\WorkoutCategory;
use App\Models\Exercice;
use App\Models\ExerciceCategory;
use App\Http\Requests\User\CompleteEventRequest;
use App\Http\Requests\User\SaveEventRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class CalendarController extends Controller
{
    // Vérifier l'accès premium
    private function checkPremiumAccess()
    {
        $user = auth()->user();

        if (!$user->hasRole('user') && !$user->hasRole('editor') && !$user->hasRole('admin')) {
            abort(403, 'Cette fonctionnalité est réservée aux membres premium');
        }
    }

    // Seul le propriétaire peut consulter ou modifier une activité
    private function ensureOwner(Event $event): void
    {
        if ((int) $event->user_id !== (int) auth()->id()) {
            abort(403);
        }
    }

    /**
     * Liste des événements (vue liste chronologique)
     */
    public function index(Request $request)
    {
        $this->checkPremiumAccess();

        $query = Event::forUser(auth()->id());

        // Filtres
        if ($request->has('type') && $request->type !== 'all') {
            $query->byType($request->type);
        }

        if ($request->has('status') && $request->status !== 'all') {
            $query->byStatus($request->status);
        }

        // Événements de cette semaine
        $thisWeekEvents = Event::forUser(auth()->id())
            ->thisWeek()
            ->planned()
            ->get();

        // Événements à venir (après cette semaine)
        $upcomingEvents = Event::forUser(auth()->id())
            ->upcoming()
            ->where('event_date', '>', now()->endOfWeek())
            ->get();

        // Événements passés à compléter
        $needsCompletion = Event::forUser(auth()->id())
            ->needsCompletion()
            ->get();

        // Événements passés complétés
        $pastEvents = Event::forUser(auth()->id())
            ->past()
            ->completed()
            ->limit(20)
            ->get();

        // Statistiques du mois
        $monthStats = $this->getMonthStatistics();

        return view('user.calendar.index', compact(
            'thisWeekEvents',
            'upcomingEvents',
            'needsCompletion',
            'pastEvents',
            'monthStats'
        ));
    }

    /**
     * Afficher le formulaire de création
     */
    public function create(Request $request)
    {
        $this->checkPremiumAccess();

        return view('user.calendar.create');
    }

    /**
     * Afficher le formulaire d'édition
     */
    public function edit(Event $event)
    {
        $this->checkPremiumAccess();

        $this->ensureOwner($event);

        // Charger les relations pour pré-sélection
        $event->load([
            'linkables.linkable',
            'workouts.linkable',
            'exercices.linkable'
        ]);

        return view('user.calendar.edit', compact('event'));
    }


    /**
     * Créer un événement (planification) - MODIFIÉ
     */
    public function store(SaveEventRequest $request)
    {
        $validated = $this->withoutMeasureInputs($request->validated());
        $validated['color'] = Event::colorForType($validated['type']);
        $validated['user_id'] = auth()->id();

        // Séance déjà réalisée : enregistrée directement comme terminée, avec son résultat
        if ($request->boolean('already_done')) {
            $validated['status'] = 'completed';
        } else {
            $validated['status'] = 'planned';
            $validated = \Illuminate\Support\Arr::except($validated, SaveEventRequest::RESULT_FIELDS);
        }
        unset($validated['already_done']);

        try {
            $event = DB::transaction(function () use ($validated) {
                $event = Event::create($validated);
                $event->syncLinkedContents($validated['workout_id'] ?? null, $validated['exercice_ids'] ?? []);

                return $event;
            });
        } catch (\Exception $e) {
            Log::error('Erreur création événement', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur lors de la création'
                ], 500);
            }

            return back()->withErrors(['error' => 'Erreur lors de la création'])->withInput();
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'event' => $event->load('linkables.linkable'),
                'message' => 'Activité planifiée avec succès'
            ]);
        }

        return redirect()->route('user.calendar.index')
            ->with('success', 'Activité planifiée avec succès');
    }

    /**
     * Afficher un événement - MODIFIÉ
     */
    public function show(Event $event)
    {
        $this->checkPremiumAccess();

        $this->ensureOwner($event);

        // Charger toutes les relations
        $event->load([
            'linkables.linkable',
            'workouts.linkable',
            'exercices.linkable'
        ]);

        return view('user.calendar.show', compact('event'));
    }

    // ========== NOUVELLES MÉTHODES API ==========

    /**
     * API : Obtenir les sections de workout
     */
    public function getWorkoutSections()
    {
        $this->checkPremiumAccess();

        try {
            $sections = WorkoutSection::active()
                ->ordered()
                ->get(['id', 'name', 'slug'])
                ->map(function ($section) {
                    return [
                        'id' => $section->id,
                        'name' => $section->name,
                        'slug' => $section->slug,
                    ];
                });

            return response()->json($sections);
        } catch (\Exception $e) {
            Log::error('Erreur getWorkoutSections', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Erreur lors du chargement'], 500);
        }
    }

    /**
     * API : Obtenir les catégories d'une section
     */
    public function getWorkoutCategories(Request $request, $sectionId)
    {
        $this->checkPremiumAccess();

        try {
            $categories = WorkoutCategory::where('workout_section_id', $sectionId)
                ->active()
                ->ordered()
                ->get(['id', 'name', 'slug'])
                ->map(function ($category) {
                    return [
                        'id' => $category->id,
                        'name' => $category->name,
                        'slug' => $category->slug,
                    ];
                });

            return response()->json($categories);
        } catch (\Exception $e) {
            Log::error('Erreur getWorkoutCategories', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Erreur lors du chargement'], 500);
        }
    }

    /**
     * API : Obtenir les workouts d'une catégorie
     */
    public function getWorkouts(Request $request, $categoryId)
    {
        $this->checkPremiumAccess();

        try {
            $category = WorkoutCategory::findOrFail($categoryId);

            $workouts = $category->workouts()
                ->get(['workouts.id', 'workouts.title', 'workouts.slug'])
                ->map(function ($workout) {
                    return [
                        'id' => $workout->id,
                        'title' => $workout->title,
                        'slug' => $workout->slug,
                    ];
                });

            return response()->json($workouts);
        } catch (\Exception $e) {
            Log::error('Erreur getWorkouts', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Erreur lors du chargement'], 500);
        }
    }

    /**
     * API : Obtenir les catégories d'exercices
     */
    public function getExerciceCategories()
    {
        $this->checkPremiumAccess();

        try {
            $categories = ExerciceCategory::active()
                ->ordered()
                ->get(['id', 'name', 'slug'])
                ->map(function ($category) {
                    return [
                        'id' => $category->id,
                        'name' => $category->name,
                        'slug' => $category->slug,
                    ];
                });

            return response()->json($categories);
        } catch (\Exception $e) {
            Log::error('Erreur getExerciceCategories', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Erreur lors du chargement'], 500);
        }
    }

    /**
     * API : Obtenir les exercices (tous ou par catégorie)
     */
    public function getExercices(Request $request, $categoryId = null)
    {
        $this->checkPremiumAccess();

        try {
            if ($categoryId) {
                // Exercices d'une catégorie spécifique
                $category = ExerciceCategory::findOrFail($categoryId);
                $exercices = $category->exercices()
                    ->active()
                    ->ordered()
                    ->get();
            } else {
                // Tous les exercices actifs
                $exercices = Exercice::active()
                    ->ordered()
                    ->limit(100)
                    ->get();
            }

            $exercices = $exercices->map(function ($exercice) {
                return [
                    'id' => $exercice->id,
                    'titre' => $exercice->titre,
                    'niveau' => $exercice->niveau_label ?? '',
                    'type' => $exercice->type_exercice_label ?? '',
                ];
            });

            return response()->json($exercices);
        } catch (\Exception $e) {
            Log::error('Erreur getExercices', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Erreur lors du chargement'], 500);
        }
    }

    /**
     * Mettre à jour un événement
     */
    public function update(SaveEventRequest $request, Event $event)
    {
        // La modification ne touche pas au résultat (il se saisit avec « Compléter »)
        $validated = \Illuminate\Support\Arr::except(
            $this->withoutMeasureInputs($request->validated()),
            array_merge(SaveEventRequest::RESULT_FIELDS, ['already_done'])
        );
        $validated['color'] = Event::colorForType($validated['type']);

        try {
            DB::transaction(function () use ($event, $validated) {
                $event->update($validated);
                $event->syncLinkedContents($validated['workout_id'] ?? null, $validated['exercice_ids'] ?? []);
            });
        } catch (\Exception $e) {
            Log::error('Erreur mise à jour événement', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur lors de la modification'
                ], 500);
            }

            return back()->withErrors(['error' => 'Erreur lors de la modification'])->withInput();
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'event' => $event->load('linkables.linkable'),
                'message' => 'Activité modifiée avec succès'
            ]);
        }

        return redirect()->route('user.calendar.show', $event)
            ->with('success', 'Activité modifiée avec succès');
    }

    /**
     * Finaliser un événement (après réalisation)
     */
    public function complete(CompleteEventRequest $request, Event $event)
    {
        $validated = $this->withoutMeasureInputs($request->validated());
        $validated['status'] = 'completed';

        $event->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Activité finalisée avec succès'
        ]);
    }

    /**
     * Annuler un événement
     */
    public function cancel(Event $event)
    {
        $this->checkPremiumAccess();

        $this->ensureOwner($event);

        $event->update(['status' => 'cancelled']);

        return response()->json([
            'success' => true,
            'message' => 'Activité annulée'
        ]);
    }

    /**
     * Supprimer un événement
     */
    public function destroy(Event $event)
    {
        $this->checkPremiumAccess();

        $this->ensureOwner($event);

        $event->delete();

        return redirect()->route('user.calendar.index')
            ->with('success', 'Activité supprimée');
    }

    /**
     * Obtenir le nombre d'événements de la semaine (pour le badge)
     */
    public function weekCount()
    {
        $this->checkPremiumAccess();

        $count = Event::forUser(auth()->id())
            ->thisWeek()
            ->planned()
            ->count();

        return response()->json(['count' => $count]);
    }

    /**
     * Statistiques du mois
     */
    private function getMonthStatistics()
    {
        $events = Event::forUser(auth()->id())
            ->whereBetween('event_date', [
                now()->startOfMonth(),
                now()->endOfMonth()
            ])
            ->completed()
            ->get();

        return [
            'total_completed' => $events->count(),
            'average_effort' => $events->avg('effort_feeling') ? round($events->avg('effort_feeling'), 1) : 0,
            'objectives_achieved' => $events->where('objective_achieved', 'achieved')->count() + $events->where('objective_achieved', 'exceeded')->count(),
            'objectives_total' => $events->whereNotNull('objective_achieved')->count(),
            'objectives_percentage' => $events->whereNotNull('objective_achieved')->count() > 0
                ? round((($events->where('objective_achieved', 'achieved')->count() + $events->where('objective_achieved', 'exceeded')->count()) / $events->whereNotNull('objective_achieved')->count()) * 100)
                : 0,
        ];
    }

    /**
     * Créer un événement depuis un workout
     */
    public function createFromWorkout(Workout $workout)
    {
        $this->checkPremiumAccess();

        return response()->json([
            'success' => true,
            'workout' => [
                'id' => $workout->id,
                'title' => $workout->title,
                'type' => 'workout',
            ]
        ]);
    }

    /**
     * Créer un événement depuis un plan
     */
    public function createFromPlan(Plan $plan)
    {
        $this->checkPremiumAccess();

        return response()->json([
            'success' => true,
            'plan' => [
                'id' => $plan->id,
                'title' => $plan->titre,
                'type' => 'plan',
            ]
        ]);
    }


    /**
     * API pour obtenir les contenus linkables (workout/plan)
     */
    /**
     * API pour obtenir les contenus linkables (workout/plan)
     */
    public function getLinkable(Request $request, $type)
    {
        $this->checkPremiumAccess();

        try {
            if ($type === 'workout') {
                // Vérifier les colonnes disponibles dans le modèle Workout
                // Adapter selon votre structure de base de données
                $items = \App\Models\Workout::query()
                    ->select('id', 'title') // Ou 'name' si c'est le nom de la colonne
                    ->orderBy('title')
                    ->limit(100) // Limiter pour éviter trop de résultats
                    ->get()
                    ->map(function ($workout) {
                        return [
                            'id' => $workout->id,
                            'title' => $workout->title ?? $workout->name ?? 'Sans titre'
                        ];
                    });
            } elseif ($type === 'plan') {
                $items = \App\Models\Plan::query()
                    ->select('id', 'titre')
                    ->orderBy('titre')
                    ->limit(100)
                    ->get()
                    ->map(function ($plan) {
                        return [
                            'id' => $plan->id,
                            'title' => $plan->titre ?? 'Sans titre'
                        ];
                    });
            } else {
                return response()->json([]);
            }

            return response()->json($items);
        } catch (\Exception $e) {
            Log::error('Erreur getLinkable', [
                'type' => $type,
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile()
            ]);

            return response()->json([
                'error' => 'Erreur lors du chargement des contenus',
                'message' => config('app.debug') ? $e->getMessage() : 'Erreur serveur'
            ], 500);
        }
    }

    /**
     * Retire les champs guidés (heures, minutes, valeur, unité) : seules les colonnes texte sont enregistrées
     */
    private function withoutMeasureInputs(array $validated): array
    {
        return array_filter(
            $validated,
            fn ($key) => !preg_match('/_(duration_h|duration_min|distance_value|distance_unit)$/', $key),
            ARRAY_FILTER_USE_KEY
        );
    }
}
