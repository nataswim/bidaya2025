<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Support\SocialLinks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pied de page du site public : identité, liens complets sans doublon, appel à l'action,
 * application, réseaux sociaux, crédit, accessibilité et données structurées (lot 59).
 * Lot 41 : la section avant le pied de page (contact + compteur « En Ligne ») est retirée de tout le site.
 */
class PublicFooterTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_section_avant_le_pied_de_page_n_existe_plus(): void
    {
        foreach (['home', 'guide', 'application', 'contact'] as $page) {
            $this->get(route($page))
                ->assertOk()
                ->assertDontSee('Nous sommes là pour répondre à vos questions.')
                ->assertDontSee('En Ligne : - Visiteurs')
                ->assertDontSee('nataswimshop.com/boutique', false)
                // le reste du pied de page est conservé
                ->assertSee('Mentions', false);
        }
    }

    /** HTML du pied de page seul */
    private function footer(string $html): string
    {
        $start = strpos($html, '<footer class="nf"');
        $this->assertNotFalse($start, 'pied de page absent');

        return substr($html, $start, strpos($html, '</footer>', $start) - $start);
    }

    public function test_identite_liens_et_barre_du_bas(): void
    {
        $footer = $this->footer($this->get(route('home'))->assertOk()->getContent());

        $this->assertStringContainsString('<span>Nataswim</span>', $footer);
        $this->assertStringNotContainsString("Nata'Swim", $footer);
        $this->assertStringNotContainsString('Aucun spam', $footer);
        $this->assertStringNotContainsString('<i class="fas', $footer);           // plus d'icônes devant les liens

        foreach (['public.index', 'public.fiches.index', 'public.videos.index', 'public.workouts.index', 'exercices.index',
                  'public.catalogue.index', 'tools.index', 'directory.index', 'ebook.index', 'application', 'pricing', 'guide',
                  'about', 'features', 'contact'] as $name) {
            $this->assertStringContainsString('href="' . route($name) . '"', $footer, $name);
        }

        // Liens légaux : une seule fois chacun
        foreach (['legal', 'privacy', 'cookies', 'accessibility'] as $name) {
            $this->assertSame(1, substr_count($footer, 'href="' . route($name) . '"'), $name);
        }

        $this->assertStringContainsString('Haut de page', $footer);
        $this->assertStringContainsString('Site conçu et développé par', $footer);
        $this->assertStringContainsString('https://mycreanet.fr/realisations-projets/', $footer);
        $this->assertStringContainsString('aria-labelledby="nf-g1-title"', $footer);
        $this->assertStringContainsString('aria-label="Informations légales"', $footer);
    }

    public function test_appel_a_l_action_selon_le_visiteur(): void
    {
        $guest = $this->footer($this->get(route('home'))->getContent());
        $this->assertStringContainsString('Créer un compte gratuit', $guest);
        $this->assertStringContainsString('href="' . route('register') . '"', $guest);
        $this->assertStringContainsString('Découvrir le Premium', $guest);

        $role = Role::firstOrCreate(['slug' => 'visitor'], ['name' => 'visitor', 'display_name' => 'Visitor']);
        $member = User::factory()->create(['role_id' => $role->id, 'first_name' => 'Sophie']);
        $logged = $this->footer($this->actingAs($member)->get(route('home'))->getContent());
        $this->assertStringContainsString('Bon retour, Sophie', $logged);
        $this->assertStringContainsString('href="' . route('user.dashboard') . '"', $logged);
        $this->assertStringNotContainsString('Créer un compte gratuit', $logged);
    }

    public function test_application_reseaux_sociaux_et_donnees_structurees(): void
    {
        $html = $this->get(route('home'))->getContent();
        $footer = $this->footer($html);

        $this->assertStringContainsString('id="nfInstall" hidden', $footer);      // visible seulement si le navigateur le permet
        $this->assertStringContainsString('href="' . route('application') . '"', $footer);

        foreach (SocialLinks::urls() as $url) {
            $this->assertStringContainsString('href="' . $url . '"', $footer);
        }
        $this->assertStringContainsString('"sameAs":["' . SocialLinks::urls()[0] . '"', $html); // données structurées
    }

    public function test_les_pages_outils_et_l_annuaire_gardent_le_simple_retour_accueil(): void
    {
        foreach (['tools.index', 'tools.bmi', 'directory.index'] as $name) {
            $this->get(route($name))->assertOk()
                ->assertDontSee('<footer class="nf"', false)
                ->assertSee('class="tl-footer"', false);
        }
        // L'annuaire garde le menu du haut du site
        $this->get(route('directory.index'))->assertSee('id="navbarNav"', false);
    }
}
