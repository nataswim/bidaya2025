<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Role;
use App\Models\User;
use App\Services\TrainingProgressService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Page « Mes progrès » (lot 28).
 */
class MemberProgressTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $slug): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => $slug, 'display_name' => ucfirst($slug)]);

        return User::factory()->create(['role_id' => $role->id]);
    }

    private function event(User $user, array $attributes): Event
    {
        return Event::create(array_merge([
            'user_id' => $user->id, 'title' => 'Séance', 'type' => 'entrainement', 'color' => '#0173b4',
            'event_date' => now()->toDateString(), 'event_time' => '08:00', 'status' => 'completed',
        ], $attributes));
    }

    public function test_les_durees_libres_sont_converties_en_minutes(): void
    {
        $this->assertSame(85, TrainingProgressService::parseMinutes('1h25'));
        $this->assertSame(60, TrainingProgressService::parseMinutes('1 h'));
        $this->assertSame(85, TrainingProgressService::parseMinutes('1 h 25 min'));
        $this->assertSame(45, TrainingProgressService::parseMinutes('45 min'));
        $this->assertSame(45, TrainingProgressService::parseMinutes('45'));
        $this->assertSame(90, TrainingProgressService::parseMinutes('1:30'));
        $this->assertSame(90, TrainingProgressService::parseMinutes('1,5h'));
        $this->assertNull(TrainingProgressService::parseMinutes('long'));
        $this->assertNull(TrainingProgressService::parseMinutes(null));
    }

    public function test_les_distances_libres_sont_converties_en_kilometres(): void
    {
        $this->assertSame(10.5, TrainingProgressService::parseKilometers('10.5 km'));
        $this->assertSame(2.5, TrainingProgressService::parseKilometers('2,5km'));
        $this->assertSame(2.5, TrainingProgressService::parseKilometers('2500 m'));
        $this->assertSame(3.2, TrainingProgressService::parseKilometers('3200'));
        $this->assertSame(12.0, TrainingProgressService::parseKilometers('12'));
        $this->assertNull(TrainingProgressService::parseKilometers('?'));
    }

    public function test_un_visiteur_n_a_pas_acces_aux_progres(): void
    {
        $this->actingAs($this->userWithRole('visitor'))
            ->get(route('user.progress'))
            ->assertForbidden();
    }

    public function test_la_page_invite_a_completer_des_seances_quand_il_n_y_a_rien(): void
    {
        $this->actingAs($this->userWithRole('user'))
            ->get(route('user.progress'))
            ->assertOk()
            ->assertSee('Vos progrès apparaîtront ici');
    }

    public function test_les_totaux_et_les_douleurs_sont_calcules(): void
    {
        $user = $this->userWithRole('user');
        $this->event($user, ['discipline' => 'Natation', 'actual_distance' => '2500 m', 'actual_duration' => '1h', 'effort_feeling' => 6, 'objective_achieved' => 'achieved']);
        $this->event($user, ['discipline' => 'Course à pied', 'actual_distance' => '10 km', 'actual_duration' => '50 min', 'effort_feeling' => 8,
            'objective_achieved' => 'exceeded', 'pain_discomfort' => 'Gêne au genou droit']);
        // séance prévue passée non complétée : compte dans la régularité
        $this->event($user, ['status' => 'planned', 'event_date' => now()->subDays(2)->toDateString()]);
        // séance d'un autre membre : ignorée
        $this->event($this->userWithRole('user'), ['actual_distance' => '42 km']);

        $stats = app(TrainingProgressService::class)->forUser($user);
        $this->assertSame(2, $stats['totals']['sessions']);
        $this->assertSame(12.5, $stats['totals']['km']);
        $this->assertSame(1.8, $stats['totals']['hours']);
        $this->assertSame(7.0, $stats['totals']['effort']);
        $this->assertSame(67, $stats['totals']['regularity']);

        $this->actingAs($user)
            ->get(route('user.progress'))
            ->assertOk()
            ->assertSee('Kilomètres par semaine')
            ->assertSee('Natation')
            ->assertSee('Course à pied')
            ->assertSee('Gêne au genou droit');
    }
}
