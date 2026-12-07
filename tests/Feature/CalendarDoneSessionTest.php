<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Role;
use App\Models\User;
use App\Support\TrainingMeasures;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Lot 32 : séance déjà faite en un seul formulaire, durée et distance en champs guidés.
 */
class CalendarDoneSessionTest extends TestCase
{
    use RefreshDatabase;

    private function premium(): User
    {
        $role = Role::firstOrCreate(['slug' => 'user'], ['name' => 'user', 'display_name' => 'Premium']);

        return User::factory()->create(['role_id' => $role->id]);
    }

    private function base(array $extra = []): array
    {
        return array_merge([
            'title' => 'Footing', 'type' => 'entrainement',
            'event_date' => now()->toDateString(), 'event_time' => '07:30',
        ], $extra);
    }

    public function test_les_textes_produits_par_les_champs_guides(): void
    {
        $this->assertSame('1h25', TrainingMeasures::formatDuration(1, 25));
        $this->assertSame('2h', TrainingMeasures::formatDuration(2, 0));
        $this->assertSame('45 min', TrainingMeasures::formatDuration(null, 45));
        $this->assertNull(TrainingMeasures::formatDuration('', ''));
        $this->assertSame('10.5 km', TrainingMeasures::formatDistance('10,5', 'km'));
        $this->assertSame('2500 m', TrainingMeasures::formatDistance(2500, 'm'));
        $this->assertNull(TrainingMeasures::formatDistance('', 'km'));

        // Pré-remplissage depuis les anciens textes
        $this->assertSame(['h' => 1, 'min' => 30], TrainingMeasures::splitDuration('1h30'));
        $this->assertSame(['value' => 2500, 'unit' => 'm'], TrainingMeasures::splitDistance('2500 m'));
        $this->assertSame(['value' => '10.5', 'unit' => 'km'], TrainingMeasures::splitDistance('10.5 km'));
    }

    public function test_une_seance_deja_faite_est_enregistree_terminee_avec_son_resultat(): void
    {
        $user = $this->premium();

        $this->actingAs($user)->post(route('user.calendar.store'), $this->base([
            'already_done' => '1',
            'effort_feeling' => 6, 'objective_achieved' => 'achieved',
            'actual_duration_h' => 1, 'actual_duration_min' => 5,
            'actual_distance_value' => '2500', 'actual_distance_unit' => 'm',
            'pain_discomfort' => 'RAS',
        ]))->assertRedirect();

        $event = Event::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('completed', $event->status);
        $this->assertSame('1h05', $event->actual_duration);
        $this->assertSame('2500 m', $event->actual_distance);
        $this->assertSame(6, (int) $event->effort_feeling);
    }

    public function test_le_ressenti_est_obligatoire_pour_une_seance_deja_faite(): void
    {
        $this->actingAs($this->premium())
            ->post(route('user.calendar.store'), $this->base(['already_done' => '1']))
            ->assertSessionHasErrors(['effort_feeling', 'objective_achieved']);
    }

    public function test_une_seance_planifiee_ignore_le_resultat_et_garde_la_duree_prevue(): void
    {
        $user = $this->premium();

        $this->actingAs($user)->post(route('user.calendar.store'), $this->base([
            'already_done' => '0',
            'planned_duration_h' => 0, 'planned_duration_min' => 50,
            'planned_distance_value' => '10', 'planned_distance_unit' => 'km',
            'effort_feeling' => 9,
        ]))->assertRedirect();

        $event = Event::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('planned', $event->status);
        $this->assertSame('50 min', $event->planned_duration);
        $this->assertSame('10 km', $event->planned_distance);
        $this->assertNull($event->effort_feeling);
    }

    public function test_completer_une_seance_avec_les_champs_guides(): void
    {
        $user = $this->premium();
        $event = Event::create(array_merge($this->base(), ['user_id' => $user->id, 'color' => '#0173b4', 'status' => 'planned']));

        $this->actingAs($user)->postJson(route('user.calendar.complete', $event), [
            'effort_feeling' => 7, 'objective_achieved' => 'exceeded',
            'actual_duration_h' => 0, 'actual_duration_min' => 42,
            'actual_distance_value' => '8.2', 'actual_distance_unit' => 'km',
        ])->assertOk()->assertJson(['success' => true]);

        $event->refresh();
        $this->assertSame('completed', $event->status);
        $this->assertSame('42 min', $event->actual_duration);
        $this->assertSame('8.2 km', $event->actual_distance);
    }

    public function test_le_formulaire_propose_le_mode_seance_deja_faite(): void
    {
        $this->actingAs($this->premium())
            ->get(route('user.calendar.create', ['mode' => 'done']))
            ->assertOk()
            ->assertSee('déjà fait cette séance')
            ->assertSee('Résultat de la séance')
            ->assertSee('name="actual_duration_h"', false)
            ->assertSee('name="planned_distance_unit"', false);
    }
}
