<?php

namespace Tests\Feature;

use App\Models\DirectoryCategory;
use App\Models\DirectoryLink;
use App\Models\DirectorySubcategory;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Annuaire de liens utiles : pages publiques, compteur de clics, propositions des membres,
 * administration (admins seulement), icône du site, import du contenu de départ.
 */
class DirectoryTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $slug): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => $slug, 'display_name' => ucfirst($slug)]);

        return User::factory()->create(['role_id' => $role->id]);
    }

    /** Catégorie + sous-catégorie + un lien publié + une proposition en attente */
    private function sample(): array
    {
        $category = DirectoryCategory::create(['name' => 'Technique de nage', 'slug' => 'technique-de-nage', 'description' => 'Sites de technique', 'sort_order' => 1, 'is_active' => true]);
        $sub = DirectorySubcategory::create(['directory_category_id' => $category->id, 'name' => 'Portails', 'slug' => 'portails', 'sort_order' => 1, 'is_active' => true]);
        $published = DirectoryLink::create(['directory_subcategory_id' => $sub->id, 'title' => 'Swim Smooth', 'url' => 'https://www.swimsmooth.com', 'description' => 'Référence du crawl', 'stars' => 5, 'status' => 'published']);
        $pending = DirectoryLink::create(['directory_subcategory_id' => $sub->id, 'title' => 'Site proposé', 'url' => 'https://propose.example', 'stars' => 3, 'status' => 'pending']);

        return [$category, $sub, $published, $pending];
    }

    public function test_les_pages_publiques_affichent_categories_liens_et_etoiles(): void
    {
        [$category, , $published] = $this->sample();

        $this->get(route('directory.index'))->assertOk()
            ->assertSee('Annuaire de liens utiles')
            ->assertSee('Technique de nage')
            ->assertSee(route('directory.category', $category), false)
            ->assertSee('Proposer un lien');

        $this->get('/outils/annuaire/technique-de-nage')->assertOk()
            ->assertSee('Swim Smooth')
            ->assertSee('swimsmooth.com')                         // domaine sans « www. »
            ->assertSee('Référence du crawl')
            ->assertSee('aria-label="Note : 5 sur 5"', false)
            ->assertSee(route('directory.go', $published), false)
            ->assertSee('rel="noopener nofollow"', false)
            ->assertDontSee('Site proposé');                       // proposition non validée : invisible
    }

    public function test_une_categorie_masquee_n_est_pas_visible(): void
    {
        [$category] = $this->sample();
        $category->update(['is_active' => false]);

        $this->get(route('directory.index'))->assertDontSee('Technique de nage');
        $this->get(route('directory.category', $category))->assertNotFound();
    }

    public function test_un_clic_compte_et_redirige_vers_le_site(): void
    {
        [, , $published, $pending] = $this->sample();

        $this->get(route('directory.go', $published))->assertRedirect('https://www.swimsmooth.com');
        $this->get(route('directory.go', $published));
        $this->assertSame(2, $published->fresh()->clicks);

        // Une proposition non publiée ne redirige pas
        $this->get(route('directory.go', $pending))->assertNotFound();
    }

    public function test_un_visiteur_qui_veut_proposer_un_lien_va_vers_l_inscription(): void
    {
        $this->sample();

        $this->get(route('directory.index'))->assertSee('href="' . route('register') . '"', false);
        $this->get(route('directory.create'))->assertRedirect(route('register'));
        $this->post(route('directory.store'), [])->assertRedirect(route('login'));
    }

    public function test_un_membre_propose_un_lien_qui_attend_la_validation(): void
    {
        [, $sub] = $this->sample();
        $member = $this->userWithRole('visitor');

        $this->actingAs($member)->get(route('directory.create'))->assertOk()->assertSee('Portails');

        $this->actingAs($member)->post(route('directory.store'), [
            'directory_subcategory_id' => $sub->id,
            'title' => 'Mon site favori',
            'url' => 'https://favori.example/page',
            'description' => 'Très utile',
        ])->assertRedirect(route('directory.index'))->assertSessionHas('success');

        $link = DirectoryLink::where('title', 'Mon site favori')->firstOrFail();
        $this->assertSame('pending', $link->status);
        $this->assertSame($member->id, $link->proposed_by);
        $this->get(route('directory.category', 'technique-de-nage'))->assertDontSee('Mon site favori');

        // Adresse invalide refusée
        $this->actingAs($member)->post(route('directory.store'), [
            'directory_subcategory_id' => $sub->id, 'title' => 'X', 'url' => 'javascript:alert(1)',
        ])->assertSessionHasErrors('url');
    }

    public function test_l_administration_est_reservee_aux_admins(): void
    {
        $this->sample();

        foreach (['visitor', 'editor'] as $role) {
            $user = $this->userWithRole($role);
            $this->actingAs($user)->get(route('admin.directory-links.index'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.directory-categories.index'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.directory-subcategories.index'))->assertForbidden();
        }

        $admin = $this->userWithRole('admin');
        $this->actingAs($admin)->get(route('admin.directory-links.index'))->assertOk()
            ->assertSee('Swim Smooth')->assertSee('Site proposé')->assertSee('Valider');
        $this->actingAs($admin)->get(route('admin.directory-categories.index'))->assertOk()->assertSee('Technique de nage');
        $this->actingAs($admin)->get(route('admin.directory-subcategories.index'))->assertOk()->assertSee('Portails');
    }

    public function test_l_admin_valide_note_et_trie_par_clics(): void
    {
        Http::fake(['*' => Http::response('', 404)]);
        [, , $published, $pending] = $this->sample();
        $published->update(['clicks' => 12]);
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)->post(route('admin.directory-links.approve', $pending))->assertRedirect();
        $this->assertSame('published', $pending->fresh()->status);

        $this->actingAs($admin)->patch(route('admin.directory-links.stars', $published), ['stars' => 2])->assertRedirect();
        $this->assertSame(2, $published->fresh()->stars);
        $this->actingAs($admin)->patch(route('admin.directory-links.stars', $published), ['stars' => 6])->assertSessionHasErrors('stars');

        $html = $this->actingAs($admin)->get(route('admin.directory-links.index', ['sort' => 'clicks']))->assertOk()->getContent();
        $this->assertLessThan(strpos($html, 'Site proposé'), strpos($html, 'Swim Smooth'));
    }

    public function test_l_admin_cree_categorie_sous_categorie_et_lien_avec_icone_recuperee(): void
    {
        Storage::fake('public');
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        Http::fake([
            'https://outil.example/' => Http::response('<html><head><link rel="icon" href="/img/logo.png"></head></html>', 200, ['Content-Type' => 'text/html']),
            'https://outil.example/img/logo.png' => Http::response($png, 200, ['Content-Type' => 'image/png']),
            '*' => Http::response('', 404),
        ]);
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)->post(route('admin.directory-categories.store'), ['name' => 'Logiciels & outils', 'is_active' => 1])
            ->assertRedirect(route('admin.directory-categories.index'));
        $category = DirectoryCategory::where('slug', 'logiciels-outils')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.directory-subcategories.store'), ['directory_category_id' => $category->id, 'name' => 'Analyse vidéo', 'is_active' => 1])
            ->assertRedirect(route('admin.directory-subcategories.index'));
        $sub = $category->subcategories()->firstOrFail();

        $this->actingAs($admin)->post(route('admin.directory-links.store'), [
            'directory_subcategory_id' => $sub->id,
            'title' => 'Outil',
            'url' => 'https://outil.example/',
            'description' => 'Un outil',
            'stars' => 4,
            'status' => 'published',
            'fetch_icon' => 1,
        ])->assertRedirect(route('admin.directory-links.index'));

        $link = DirectoryLink::where('title', 'Outil')->firstOrFail();
        $this->assertNotNull($link->icon_path);
        Storage::disk('public')->assertExists($link->icon_path);
        $this->assertStringEndsWith('.png', $link->icon_path);

        $this->get(route('directory.category', $category))->assertSee($link->icon_url, false)->assertSee('aria-label="Note : 4 sur 5"', false);
    }

    public function test_pas_d_icone_svg_et_icone_par_defaut_si_introuvable(): void
    {
        Storage::fake('public');
        Http::fake([
            'https://vector.example/' => Http::response('<link rel="icon" href="/logo.svg">', 200),
            '*' => Http::response('<svg xmlns="http://www.w3.org/2000/svg"></svg>', 200, ['Content-Type' => 'image/svg+xml']),
        ]);
        [, $sub] = $this->sample();
        $link = DirectoryLink::create(['directory_subcategory_id' => $sub->id, 'title' => 'Vecteur', 'url' => 'https://vector.example/', 'stars' => 3, 'status' => 'published']);

        $this->assertFalse(app(\App\Services\DirectoryIconService::class)->fetch($link));
        $this->assertNull($link->fresh()->icon_path);
        $this->get(route('directory.category', 'technique-de-nage'))->assertSee('dir-link__icon--default', false);
    }

    public function test_l_annuaire_est_dans_le_menu_outils_et_sur_la_page_outils(): void
    {
        $this->get(route('home'))->assertOk()->assertSee('Annuaire de liens')->assertSee(route('directory.index'), false);
        $this->get(route('tools.index'))->assertOk()->assertSee('Annuaire de liens utiles')->assertSee(route('directory.index'), false);
    }

    public function test_import_du_contenu_de_depart_sans_doublon(): void
    {
        $this->artisan('directory:import')->assertSuccessful();

        $this->assertSame(9, DirectoryCategory::count());
        $this->assertSame(26, DirectorySubcategory::count());
        $this->assertSame(55, DirectoryLink::count());
        $this->assertSame(55, DirectoryLink::where('stars', 3)->published()->count());
        $this->assertTrue(DirectoryLink::where('url', 'https://triathlete.com/training/swim')->exists());

        // Relancer n'ajoute rien
        $this->artisan('directory:import')->assertSuccessful();
        $this->assertSame(55, DirectoryLink::count());
    }
}
