<?php

namespace Tests\Feature;

use App\Models\FichesCategory;
use App\Models\PageHero;
use App\Models\Role;
use App\Models\User;
use App\Models\Video;
use App\Support\HeroBackground;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Lot 64 : arrière-plan des bandeaux de titre (vidéo du serveur, YouTube ou couleur)
 * pour les catégories / sous-catégories et les 7 pages principales des rubriques
 */
class HeroBackgroundTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $slug): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => $slug, 'display_name' => ucfirst($slug)]);

        return User::factory()->create(['role_id' => $role->id]);
    }

    private function storeCategory(array $hero): FichesCategory
    {
        $this->actingAs($this->userWithRole('admin'))
            ->post(route('admin.fiches-categories.store'), ['name' => 'Crawl', 'is_active' => 1] + $hero)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.fiches-categories.index'));

        return FichesCategory::where('name', 'Crawl')->firstOrFail();
    }

    public function test_lecture_des_liens_youtube(): void
    {
        foreach ([
            'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'https://youtu.be/dQw4w9WgXcQ?t=10',
            'https://www.youtube.com/embed/dQw4w9WgXcQ',
            'https://www.youtube.com/shorts/dQw4w9WgXcQ',
            'https://m.youtube.com/watch?feature=share&v=dQw4w9WgXcQ',
            'dQw4w9WgXcQ',
        ] as $link) {
            $this->assertSame('dQw4w9WgXcQ', HeroBackground::parseYoutube($link), $link);
        }
        $this->assertNull(HeroBackground::parseYoutube('https://vimeo.com/123'));
    }

    public function test_le_formulaire_de_categorie_propose_l_arriere_plan(): void
    {
        $this->actingAs($this->userWithRole('admin'))
            ->get(route('admin.fiches-categories.create'))
            ->assertOk()
            ->assertSee('Arrière-plan du titre')
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="hero_color"', false);
    }

    public function test_les_11_formulaires_de_creation_proposent_l_arriere_plan(): void
    {
        $admin = $this->userWithRole('admin');
        foreach ([
            'categories', 'fiches-categories', 'fiches-sous-categories', 'video-categories', 'workout-sections',
            'workout-categories', 'download-categories', 'exercice-categories', 'exercice-sous-categories',
            'catalogue-sections', 'catalogue-modules',
        ] as $resource) {
            $this->actingAs($admin)->get(route("admin.{$resource}.create"))
                ->assertOk()
                ->assertSee('Arrière-plan du titre')
                ->assertSee('enctype="multipart/form-data"', false);
        }
    }

    public function test_categorie_avec_video_youtube(): void
    {
        $category = $this->storeCategory(['hero_type' => 'youtube', 'hero_youtube' => 'https://youtu.be/dQw4w9WgXcQ', 'hero_color' => '#123456']);

        $this->assertSame('youtube', $category->hero_video_type);
        $this->assertSame('dQw4w9WgXcQ', $category->hero_video);
        $this->assertSame('#123456', $category->hero_color);

        $this->get(route('public.fiches.category', $category))
            ->assertOk()
            ->assertSee('class="nh-hero', false)
            ->assertSee('youtube-nocookie.com/embed/dQw4w9WgXcQ', false)
            ->assertSee('background: #123456', false);
    }

    public function test_categorie_avec_video_envoyee_puis_retiree(): void
    {
        Storage::fake('public');
        $category = $this->storeCategory([
            'hero_type' => 'upload',
            'hero_file' => UploadedFile::fake()->create('nage.mp4', 800, 'video/mp4'),
        ]);

        $this->assertSame('server', $category->hero_video_type);
        $this->assertStringStartsWith('bandeaux/', $category->hero_video);
        Storage::disk('public')->assertExists($category->hero_video);

        $this->get(route('public.fiches.category', $category))
            ->assertSee('<video class="nh-hero-media"', false)
            ->assertSee('storage/' . $category->hero_video, false);

        // Retour à la couleur seule : le fichier envoyé est supprimé
        $old = $category->hero_video;
        $this->actingAs($this->userWithRole('admin'))
            ->put(route('admin.fiches-categories.update', $category), ['name' => 'Crawl', 'slug' => $category->slug, 'hero_type' => 'none', 'hero_color' => '#0b5ed7'])
            ->assertSessionHasNoErrors();

        $category->refresh();
        $this->assertNull($category->hero_video_type);
        Storage::disk('public')->assertMissing($old);

        $this->get(route('public.fiches.category', $category))
            ->assertDontSee('nh-hero-media', false)
            ->assertSee('background: #0b5ed7', false);
    }

    public function test_categorie_avec_une_video_du_module_videos(): void
    {
        $video = Video::create(['title' => 'Virage culbute', 'slug' => 'virage', 'type' => 'upload', 'file_path' => 'videos/virage.mp4', 'is_published' => true]);

        $category = $this->storeCategory(['hero_type' => 'library', 'hero_library' => $video->id]);

        $this->assertSame('server', $category->hero_video_type);
        $this->assertSame('videos/virage.mp4', $category->hero_video);
    }

    public function test_garder_la_video_actuelle_en_changeant_la_couleur(): void
    {
        $category = $this->storeCategory(['hero_type' => 'youtube', 'hero_youtube' => 'dQw4w9WgXcQ']);

        $this->actingAs($this->userWithRole('admin'))
            ->put(route('admin.fiches-categories.update', $category), ['name' => 'Crawl', 'slug' => $category->slug, 'hero_type' => 'keep', 'hero_color' => '#654321'])
            ->assertSessionHasNoErrors();

        $category->refresh();
        $this->assertSame('dQw4w9WgXcQ', $category->hero_video);
        $this->assertSame('#654321', $category->hero_color);
    }

    public function test_erreurs_de_saisie(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)->post(route('admin.fiches-categories.store'), ['name' => 'A', 'hero_type' => 'youtube', 'hero_youtube' => 'https://vimeo.com/1'])
            ->assertSessionHasErrors('hero_youtube');
        $this->actingAs($admin)->post(route('admin.fiches-categories.store'), ['name' => 'B', 'hero_type' => 'upload', 'hero_file' => UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors('hero_file');
        $this->actingAs($admin)->post(route('admin.fiches-categories.store'), ['name' => 'C', 'hero_type' => 'none', 'hero_color' => 'rouge'])
            ->assertSessionHasErrors('hero_color');

        // Aucune catégorie créée quand l'arrière-plan est refusé
        $this->assertSame(0, FichesCategory::count());
    }

    public function test_categorie_sans_reglage_couleur_de_la_rubrique(): void
    {
        $category = FichesCategory::create(['name' => 'Dos', 'slug' => 'dos', 'is_active' => true]);

        $this->get(route('public.fiches.category', $category))
            ->assertOk()
            ->assertSee('background: ' . HeroBackground::defaultColor('fiches'), false)
            ->assertDontSee('nh-hero-media', false);
    }

    public function test_pages_principales_video_par_defaut_puis_reglee(): void
    {
        // Jamais réglée : vidéo du site
        $this->get(route('public.fiches.index'))->assertOk()->assertSee('nataswim-sport-training-0.mp4', false);

        $this->actingAs($this->userWithRole('admin'))
            ->get(route('admin.page-heroes.index'))
            ->assertOk()
            ->assertSee('Fiches (/fiches)');

        $this->actingAs($this->userWithRole('admin'))
            ->put(route('admin.page-heroes.update', 'fiches'), ['hero_type' => 'youtube', 'hero_youtube' => 'dQw4w9WgXcQ', 'hero_color' => '#137a4b'])
            ->assertRedirect(route('admin.page-heroes.index'));

        $this->get(route('public.fiches.index'))
            ->assertSee('youtube-nocookie.com/embed/dQw4w9WgXcQ', false)
            ->assertDontSee('nataswim-sport-training-0.mp4', false);

        // Retour à la vidéo du site par défaut
        $this->actingAs($this->userWithRole('admin'))
            ->put(route('admin.page-heroes.update', 'fiches'), ['hero_type' => 'default', 'hero_color' => '#137a4b']);
        $this->assertSame('default', PageHero::for('fiches')->hero_video_type);
        $this->get(route('public.fiches.index'))->assertSee('nataswim-sport-training-0.mp4', false);

        // Couleur seule
        $this->actingAs($this->userWithRole('admin'))
            ->put(route('admin.page-heroes.update', 'fiches'), ['hero_type' => 'none', 'hero_color' => '#222222']);
        $this->get(route('public.fiches.index'))
            ->assertDontSee('nataswim-sport-training-0.mp4', false)
            ->assertSee('background: #222222', false);
    }

    public function test_page_principale_inconnue_et_acces_reserve_a_l_admin(): void
    {
        $this->actingAs($this->userWithRole('admin'))->get(route('admin.page-heroes.edit', 'inconnue'))->assertNotFound();
        $this->actingAs($this->userWithRole('editor'))->get(route('admin.page-heroes.index'))->assertForbidden();
        $this->actingAs($this->userWithRole('editor'))
            ->put(route('admin.page-heroes.update', 'fiches'), ['hero_type' => 'none'])
            ->assertForbidden();
    }
}
