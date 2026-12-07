<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\MediaCategory;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Médiathèque de l'administration (lot 19). Les fichiers sont écrits sur un disque simulé.
 */
class MediaAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $role = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'admin', 'display_name' => 'Admin']);
        $this->admin = User::factory()->create(['role_id' => $role->id]);
    }

    private function upload(string $fichier = 'photo_piscine-test.jpg'): Media
    {
        $this->actingAs($this->admin)
            ->post(route('admin.media.store'), [
                'files' => [UploadedFile::fake()->image($fichier, 800, 600)],
            ])
            ->assertRedirect(route('admin.media.index'));

        return Media::latest('id')->firstOrFail();
    }

    private function categorie(string $nom = 'Piscine'): MediaCategory
    {
        return MediaCategory::create(['name' => $nom, 'slug' => \Illuminate\Support\Str::slug($nom) . '-' . uniqid(), 'color' => '#0173b4']);
    }

    public function test_un_visiteur_n_accede_pas_a_la_mediatheque(): void
    {
        $role = Role::firstOrCreate(['slug' => 'visitor'], ['name' => 'visitor', 'display_name' => 'Visiteur']);

        $this->actingAs(User::factory()->create(['role_id' => $role->id]))
            ->get(route('admin.media.index'))
            ->assertForbidden();
    }

    public function test_la_mediatheque_s_affiche(): void
    {
        $this->actingAs($this->admin)->get(route('admin.media.index'))->assertOk();
    }

    public function test_envoyer_une_image(): void
    {
        $media = $this->upload('photo_piscine-test.jpg');

        // Nom d'affichage nettoyé, fichier stocké, dimensions relevées
        $this->assertSame('Photo Piscine Test', $media->name);
        $this->assertStringStartsWith('media/', $media->path);
        Storage::disk('public')->assertExists($media->path);
        $this->assertSame(800, $media->metadata['width']);
        $this->assertSame(600, $media->metadata['height']);
        $this->assertSame($this->admin->id, (int) $media->uploaded_by);
    }

    public function test_modifier_un_media(): void
    {
        $media = $this->upload();
        $categorie = $this->categorie();

        $this->actingAs($this->admin)
            ->put(route('admin.media.update', $media), [
                'name' => 'Bassin olympique',
                'alt_text' => 'Vue du bassin',
                'media_category_id' => $categorie->id,
            ])
            ->assertRedirect(route('admin.media.show', $media));

        $media->refresh();
        $this->assertSame('Bassin olympique', $media->name);
        $this->assertSame($categorie->id, (int) $media->media_category_id);
    }

    public function test_le_nom_est_obligatoire_pour_modifier_un_media(): void
    {
        $media = $this->upload();

        $this->actingAs($this->admin)
            ->put(route('admin.media.update', $media), ['name' => ''])
            ->assertSessionHasErrors('name');
    }

    public function test_supprimer_un_media_supprime_aussi_le_fichier(): void
    {
        $media = $this->upload();
        $chemin = $media->path;

        $this->actingAs($this->admin)
            ->delete(route('admin.media.destroy', $media))
            ->assertRedirect(route('admin.media.index'));

        $this->assertNull(Media::find($media->id));
        Storage::disk('public')->assertMissing($chemin);
    }

    public function test_actions_en_masse(): void
    {
        $a = $this->upload('a.jpg');
        $b = $this->upload('b.jpg');
        $categorie = $this->categorie();

        $this->actingAs($this->admin)
            ->post(route('admin.media.bulk-action'), [
                'action' => 'change_category',
                'media_ids' => json_encode([$a->id, $b->id]),
                'category_id' => $categorie->id,
            ])
            ->assertSessionHas('success');

        $this->assertSame(2, Media::where('media_category_id', $categorie->id)->count());

        $this->actingAs($this->admin)
            ->post(route('admin.media.bulk-action'), [
                'action' => 'delete',
                'media_ids' => json_encode([$a->id, $b->id]),
            ])
            ->assertSessionHas('success');

        $this->assertSame(0, Media::count());
        Storage::disk('public')->assertMissing($a->path);
    }

    public function test_une_categorie_contenant_des_medias_ne_peut_pas_etre_supprimee(): void
    {
        $categorie = $this->categorie();
        $media = $this->upload();
        $media->update(['media_category_id' => $categorie->id]);

        $this->actingAs($this->admin)
            ->delete(route('admin.media.categories.destroy', $categorie))
            ->assertSessionHas('error');

        $this->assertNotNull($categorie->fresh());
    }

    public function test_deux_categories_du_meme_nom_ont_des_slugs_differents(): void
    {
        foreach ([1, 2] as $i) {
            $this->actingAs($this->admin)
                ->post(route('admin.media.categories.store'), ['name' => 'Bassins', 'color' => '#0173b4'])
                ->assertRedirect(route('admin.media.categories'));
        }

        $this->assertSame(['bassins', 'bassins-1'], MediaCategory::orderBy('id')->pluck('slug')->all());
    }
}
