<?php

namespace Tests\Feature;

use App\Models\CatalogueUnit;
use App\Models\CatalogueUnitContent;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Administration des unités du catalogue (lot 18).
 */
class CatalogueUnitAdminTest extends TestCase
{
    use RefreshDatabase;

    private const TYPES = [
        'App\Models\Post',
        'App\Models\Video',
        'App\Models\Downloadable',
        'App\Models\Fiche',
        'App\Models\Exercice',
        'App\Models\Workout',
        'App\Models\EbookFile',
    ];

    private function userWithRole(string $slug): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => $slug, 'display_name' => ucfirst($slug)]);

        return User::factory()->create(['role_id' => $role->id]);
    }

    private function moduleId(): int
    {
        $sectionId = DB::table('catalogue_sections')->insertGetId([
            'name' => 'Section test', 'slug' => 'section-test-' . uniqid(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        return DB::table('catalogue_modules')->insertGetId([
            'name' => 'Module test', 'slug' => 'module-test-' . uniqid(), 'catalogue_section_id' => $sectionId,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function unit(): CatalogueUnit
    {
        $id = DB::table('catalogue_units')->insertGetId([
            'title' => 'Unité test', 'slug' => 'unite-test-' . uniqid(), 'catalogue_module_id' => $this->moduleId(),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return CatalogueUnit::findOrFail($id);
    }

    private function exerciceId(string $titre = 'Battements de jambes'): int
    {
        return DB::table('exercices')->insertGetId([
            'titre' => $titre, 'description' => 'Test', 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_un_visiteur_n_accede_pas_aux_unites(): void
    {
        $this->actingAs($this->userWithRole('visitor'))
            ->get(route('admin.catalogue-units.index'))
            ->assertForbidden();
    }

    public function test_le_selecteur_de_contenus_fonctionne_pour_les_7_types(): void
    {
        $admin = $this->userWithRole('admin');

        foreach (self::TYPES as $type) {
            $this->actingAs($admin)
                ->getJson(route('admin.catalogue-units.api.content-by-type', ['content_type' => $type]))
                ->assertOk();
        }
    }

    public function test_le_selecteur_renvoie_le_titre_des_exercices(): void
    {
        $id = $this->exerciceId('Battements de jambes');

        $this->actingAs($this->userWithRole('admin'))
            ->getJson(route('admin.catalogue-units.api.content-by-type', ['content_type' => 'App\Models\Exercice']))
            ->assertOk()
            ->assertJsonFragment(['id' => $id, 'title' => 'Battements de jambes']);
    }

    public function test_retirer_un_contenu_d_une_unite(): void
    {
        $unit = $this->unit();
        $content = $unit->contents()->create([
            'contentable_type' => 'App\Models\Exercice', 'contentable_id' => $this->exerciceId(), 'order' => 1,
        ]);

        $this->actingAs($this->userWithRole('admin'))
            ->delete(route('admin.catalogue-units.remove-content', [$unit, $content]))
            ->assertRedirect();

        $this->assertNull(CatalogueUnitContent::find($content->id));
    }

    public function test_on_ne_peut_pas_retirer_le_contenu_d_une_autre_unite(): void
    {
        $unit = $this->unit();
        $autre = $this->unit();
        $content = $autre->contents()->create([
            'contentable_type' => 'App\Models\Exercice', 'contentable_id' => $this->exerciceId(), 'order' => 1,
        ]);

        $this->actingAs($this->userWithRole('admin'))
            ->delete(route('admin.catalogue-units.remove-content', [$unit, $content]))
            ->assertNotFound();

        $this->assertNotNull(CatalogueUnitContent::find($content->id));
    }

    public function test_ajouter_plusieurs_contenus_ignore_les_doublons(): void
    {
        $unit = $this->unit();
        $a = $this->exerciceId('A');
        $b = $this->exerciceId('B');
        $unit->contents()->create(['contentable_type' => 'App\Models\Exercice', 'contentable_id' => $a, 'order' => 1]);

        $this->actingAs($this->userWithRole('admin'))
            ->post(route('admin.catalogue-units.add-multiple-contents', $unit), [
                'contentable_type' => 'App\Models\Exercice',
                'contentable_ids' => [$a, $b],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(2, $unit->contents()->count());
    }

    public function test_modifier_une_unite_synchronise_ses_contenus(): void
    {
        $unit = $this->unit();
        $garde = $unit->contents()->create(['contentable_type' => 'App\Models\Exercice', 'contentable_id' => $this->exerciceId('Garde'), 'order' => 1]);
        $unit->contents()->create(['contentable_type' => 'App\Models\Exercice', 'contentable_id' => $this->exerciceId('Retire'), 'order' => 2]);
        $nouveau = $this->exerciceId('Nouveau');

        $this->actingAs($this->userWithRole('admin'))
            ->put(route('admin.catalogue-units.update', $unit), [
                'title' => 'Unité modifiée',
                'catalogue_module_id' => $unit->catalogue_module_id,
                'contents' => [
                    ['id' => $garde->id, 'contentable_type' => 'App\Models\Exercice', 'contentable_id' => $garde->contentable_id, 'order' => 1, 'custom_title' => 'Titre perso'],
                    ['contentable_type' => 'App\Models\Exercice', 'contentable_id' => $nouveau, 'order' => 2, 'is_required' => 1],
                ],
            ])
            ->assertRedirect(route('admin.catalogue-units.index'));

        $contenus = $unit->contents()->orderBy('order')->get();
        $this->assertCount(2, $contenus);
        $this->assertSame('Titre perso', $contenus[0]->custom_title);
        $this->assertSame($nouveau, (int) $contenus[1]->contentable_id);
        $this->assertSame('Unité modifiée', $unit->fresh()->title);
    }
}
