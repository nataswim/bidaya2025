<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Exercice;
use App\Models\Role;
use App\Models\User;
use App\Models\Workout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Calendrier de l'espace membre (lot 17) : ces tests décrivent le comportement actuel
 * et garantissent qu'il reste identique après la réorganisation du contrôleur.
 */
class CalendarTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $slug): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => $slug, 'display_name' => ucfirst($slug)]);

        return User::factory()->create(['role_id' => $role->id]);
    }

    private function workoutId(): int
    {
        return DB::table('workouts')->insertGetId([
            'title' => 'Séance test', 'slug' => 'seance-test-' . uniqid(), 'short_description' => 'Test',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function exerciceId(): int
    {
        return DB::table('exercices')->insertGetId([
            'titre' => 'Exercice test', 'description' => 'Test',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function donnees(array $remplacements = []): array
    {
        return array_merge([
            'title' => 'Entraînement du mardi',
            'type' => 'competition',
            'event_date' => now()->addDays(3)->format('Y-m-d'),
            'event_time' => '18:30',
        ], $remplacements);
    }

    private function eventFor(User $user): Event
    {
        return Event::create([
            'user_id' => $user->id, 'title' => 'Séance', 'type' => 'entrainement', 'color' => '#007bff',
            'event_date' => now()->addDay()->format('Y-m-d'), 'event_time' => '10:00', 'status' => 'planned',
        ]);
    }

    public function test_le_calendrier_est_reserve_aux_membres_premium(): void
    {
        $this->actingAs($this->userWithRole('visitor'))
            ->get(route('user.calendar.index'))
            ->assertForbidden();

        $this->actingAs($this->userWithRole('user'))
            ->get(route('user.calendar.index'))
            ->assertOk();
    }

    public function test_creer_une_activite_avec_seance_et_exercices(): void
    {
        $user = $this->userWithRole('user');
        $workoutId = $this->workoutId();
        $exercices = [$this->exerciceId(), $this->exerciceId()];

        $this->actingAs($user)
            ->post(route('user.calendar.store'), $this->donnees([
                'workout_id' => $workoutId,
                'exercice_ids' => $exercices,
            ]))
            ->assertRedirect(route('user.calendar.index'));

        $event = Event::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('#ffc107', $event->color);
        $this->assertSame('planned', $event->status);

        $liens = $event->linkables()->orderBy('order')->get();
        $this->assertCount(3, $liens);
        $this->assertSame([Workout::class, 0], [$liens[0]->linkable_type, $liens[0]->order]);
        $this->assertSame([Exercice::class, 1], [$liens[1]->linkable_type, $liens[1]->order]);
        $this->assertSame([Exercice::class, 2], [$liens[2]->linkable_type, $liens[2]->order]);
    }

    public function test_creer_une_activite_en_json(): void
    {
        $this->actingAs($this->userWithRole('user'))
            ->postJson(route('user.calendar.store'), $this->donnees())
            ->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_le_titre_est_obligatoire(): void
    {
        $this->actingAs($this->userWithRole('user'))
            ->post(route('user.calendar.store'), $this->donnees(['title' => '']))
            ->assertSessionHasErrors('title');

        $this->assertSame(0, Event::count());
    }

    public function test_modifier_une_activite_remplace_les_contenus_lies(): void
    {
        $user = $this->userWithRole('user');
        $event = $this->eventFor($user);
        $event->linkables()->create(['linkable_type' => Workout::class, 'linkable_id' => $this->workoutId(), 'order' => 0]);
        $exerciceId = $this->exerciceId();

        $this->actingAs($user)
            ->put(route('user.calendar.update', $event), $this->donnees([
                'type' => 'stage',
                'exercice_ids' => [$exerciceId],
            ]))
            ->assertRedirect(route('user.calendar.show', $event));

        $event->refresh();
        $this->assertSame('#fd7e14', $event->color);
        $this->assertSame(1, $event->linkables()->count());
        $this->assertSame(Exercice::class, $event->linkables()->first()->linkable_type);
    }

    public function test_on_ne_peut_pas_acceder_a_l_activite_d_un_autre_membre(): void
    {
        $event = $this->eventFor($this->userWithRole('user'));
        $autre = $this->userWithRole('user');

        $this->actingAs($autre)->get(route('user.calendar.show', $event))->assertForbidden();
        $this->actingAs($autre)->get(route('user.calendar.edit', $event))->assertForbidden();
        $this->actingAs($autre)->put(route('user.calendar.update', $event), $this->donnees())->assertForbidden();
        $this->actingAs($autre)->postJson(route('user.calendar.complete', $event), [])->assertForbidden();
        $this->actingAs($autre)->postJson(route('user.calendar.cancel', $event))->assertForbidden();
        $this->actingAs($autre)->delete(route('user.calendar.destroy', $event))->assertForbidden();

        $this->assertSame('planned', $event->fresh()->status);
    }

    public function test_finaliser_une_activite(): void
    {
        $user = $this->userWithRole('user');
        $event = $this->eventFor($user);

        $this->actingAs($user)
            ->postJson(route('user.calendar.complete', $event), [
                'effort_feeling' => 7,
                'objective_achieved' => 'achieved',
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertSame('completed', $event->fresh()->status);
    }

    public function test_annuler_puis_supprimer_une_activite(): void
    {
        $user = $this->userWithRole('user');
        $event = $this->eventFor($user);

        $this->actingAs($user)->postJson(route('user.calendar.cancel', $event))->assertOk();
        $this->assertSame('cancelled', $event->fresh()->status);

        $this->actingAs($user)
            ->delete(route('user.calendar.destroy', $event))
            ->assertRedirect(route('user.calendar.index'));

        $this->assertNull($event->fresh());
    }
}
