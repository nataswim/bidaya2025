<?php

namespace Tests\Feature;

use App\Support\PublicMenu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pages d'outils : nouvel outil « Départs avec bip », fine barre à la place du menu du haut,
 * page /outils sans vidéo avec les catégories en couleurs.
 */
class ToolsPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_l_outil_departs_avec_bip_s_affiche_sans_le_menu_du_haut(): void
    {
        $this->get('/outils/departs-bip')
            ->assertOk()
            ->assertSee('Départs avec bip')
            ->assertSee('Lancer la série')
            ->assertSee('class="tl-bar"', false)
            ->assertSee('Tous les outils')
            ->assertSee(route('tools.index'), false)
            ->assertDontSee('id="navbarNav"', false);
    }

    public function test_les_autres_outils_n_ont_plus_le_menu_du_haut(): void
    {
        foreach (['tools.bmi', 'tools.chronometre', 'tools.vnc', 'tools.chronometre-pro', 'tools.swimming-efficiency'] as $name) {
            $this->get(route($name))
                ->assertOk()
                ->assertSee('class="tl-bar"', false)
                ->assertDontSee('id="navbarNav"', false);
        }
    }

    public function test_la_page_outils_ne_liste_que_les_categories(): void
    {
        $response = $this->get(route('tools.index'))
            ->assertOk()
            ->assertDontSee('id="navbarNav"', false)
            ->assertSee('class="tl-bar"', false)
            ->assertDontSee('<video', false)
            ->assertDontSee('tl-cats', false)                       // plus de pastilles en haut
            ->assertDontSee('Section Outils Individuels', false);    // plus de liste d'outils un par un

        // Les 8 catégories, et aucun lien direct vers un outil
        foreach (PublicMenu::TOOL_CATEGORIES as [$label, $routeName]) {
            $response->assertSee(route($routeName), false);
        }
        foreach (['tools.bmi', 'tools.vnc', 'tools.departs-bip', 'tools.departs-bip-avance', 'tools.intervalles'] as $tool) {
            $response->assertDontSee('href="'.route($tool).'"', false);
        }
    }

    /** Contenu de la page (hors en-tête, pied de page et barre du bas) */
    private function themeContent(string $html): string
    {
        $start = strpos($html, '<div class="tl-theme">');
        $this->assertNotFalse($start, 'conteneur .tl-theme absent');

        return substr($html, $start, strpos($html, '</main>') - $start);
    }

    public function test_les_pages_outils_sont_en_noir_et_jaune_sans_icones(): void
    {
        $routes = ['tools.index', 'tools.departs-bip', 'tools.departs-bip-avance', 'tools.intervalles', 'tools.category.health', 'tools.category.nutrition',
            'tools.category.cardiac', 'tools.category.swimming', 'tools.category.running',
            'tools.category.strength', 'tools.category.practical', 'tools.category.development'];

        foreach ($routes as $name) {
            $html = $this->get(route($name))->assertOk()
                ->assertSee('css/outils.css', false)
                ->getContent();

            $this->assertStringNotContainsString('<i class="fa', $this->themeContent($html), $name);
        }
    }

    public function test_la_page_categorie_natation_propose_le_nouvel_outil(): void
    {
        $this->get(route('tools.category.swimming'))
            ->assertOk()
            ->assertDontSee('id="navbarNav"', false)
            ->assertSee(route('tools.departs-bip'), false);
    }

    public function test_l_outil_departs_avec_bip_avance_s_affiche_et_est_reference(): void
    {
        $this->get('/outils/departs-bip-avance')
            ->assertOk()
            ->assertSee('Départs avec bip avancé')
            ->assertSee('Lancer le bloc')
            ->assertSee('Répéter le bloc')
            ->assertSee('Ajouter un départ')
            ->assertSee('class="tl-bar"', false)
            ->assertDontSee('id="navbarNav"', false);

        $this->get(route('tools.category.swimming'))->assertSee(route('tools.departs-bip-avance'), false);
    }

    public function test_les_pages_outils_ont_le_fond_fonce(): void
    {
        $routes = ['tools.index', 'tools.category.swimming', 'tools.departs-bip', 'tools.departs-bip-avance', 'tools.bmi', 'tools.chronometre'];

        foreach ($routes as $name) {
            $this->get(route($name))->assertOk()
                ->assertSee('<body class="bg-light tl-dark-page">', false)
                ->assertSee('css/outils.css', false);
        }

        // Les autres pages du site gardent le fond clair
        $this->get(route('home'))->assertOk()->assertDontSee('tl-dark-page', false);
    }

    public function test_outils_et_categories_sans_menu_ni_pied_de_page_avec_retour_accueil(): void
    {
        $routes = ['tools.index', 'tools.category.health', 'tools.category.nutrition', 'tools.category.cardiac',
            'tools.category.swimming', 'tools.category.running', 'tools.category.strength', 'tools.category.practical',
            'tools.category.development', 'tools.bmi', 'tools.departs-bip', 'tools.departs-bip-avance'];

        foreach ($routes as $name) {
            $html = $this->get(route($name))->assertOk()
                ->assertSee('class="tl-bar"', false)
                ->assertDontSee('id="navbarNav"', false)
                ->assertSee('class="tl-footer"', false)
                ->assertSee('Retour à l\'accueil', false)
                ->assertDontSee('Nous partageons nos connaissances')     // pied de page du site
                ->assertDontSee('Dernieres Publications')
                ->getContent();

            // L'ancien lien auteur (texte « M H El Haouat » / « Med H El Haouat ») a disparu
            $this->assertDoesNotMatchRegularExpression('#>\s*M(ed)? H El Haouat#', $html, $name);
        }

        // Pas de lien « Tous les outils » sur /outils lui-même
        $this->get(route('tools.index'))->assertDontSee('Tous les outils');

        // Le reste du site garde son pied de page
        $this->get(route('home'))->assertOk()->assertSee('Nous partageons nos connaissances')->assertDontSee('class="tl-footer"', false);
    }

    public function test_auteur_affiche_hassan_el_haouat_2013(): void
    {
        foreach (['tools.index', 'tools.category.swimming', 'tools.bmi', 'tools.chronometre'] as $name) {
            $this->get(route($name))->assertOk()
                ->assertSee('Hassan EL HAOUAT 2013')
                ->assertSee('Consulting et conseil en organisation, pédagogie et sciences du sport');
        }
    }

    public function test_le_calculateur_d_intervalles_s_affiche_et_est_reference(): void
    {
        $this->get('/outils/calculateur-intervalles')
            ->assertOk()
            ->assertSee('Calculateur d&#039;intervalles de départ', false)
            ->assertSee('Allure VNC au 100 m')
            ->assertSee('Repères de récupération')
            ->assertSee('Exemples de séries avec votre allure')
            ->assertSee('Questions fréquentes')
            ->assertSee(route('tools.vnc'), false)
            ->assertSee('class="tl-bar"', false)
            ->assertSee('class="tl-footer"', false);

        $this->get(route('tools.category.swimming'))->assertSee(route('tools.intervalles'), false);
    }

    public function test_anciens_outils_titre_compact_sans_image_et_a_propos_en_noir(): void
    {
        $tools = ['tools.bmi', 'tools.calories', 'tools.fitness', 'tools.hydratation', 'tools.tdee-calculator', 'tools.vnc',
            'tools.carte-interactive', 'tools.chronometre', 'tools.chronometre-pro', 'tools.coherence-cardiaque',
            'tools.kcal-macros', 'tools.swimming-efficiency', 'tools.masse-grasse', 'tools.onermcalculator',
            'tools.swimming-planner', 'tools.triathlon-planner', 'tools.swimming-predictor', 'tools.running-planner',
            'tools.heart-rate-zones'];

        foreach ($tools as $name) {
            $html = $this->get(route($name))->assertOk()->getContent();

            // Titre compact noir et jaune, sans image ni bandeau turquoise
            $start = strpos($html, '<section class="tl-title">');
            $this->assertNotFalse($start, $name);
            $title = substr($html, $start, strpos($html, '</section>', $start) - $start);
            $this->assertStringNotContainsString('<img', $title, $name);
            $this->assertStringNotContainsString('<p', $title, $name);
            $this->assertStringNotContainsString('nataswim-titre3', $html, $name);

            // Section « A Propos de nos Outils » en noir
            $this->assertStringContainsString('tl-about', $html, $name);
        }

        // Le bandeau d'instructions utilisé par le script de cohérence cardiaque est conservé
        $this->get(route('tools.coherence-cardiaque'))->assertSee('id="instructionsAlert"', false);
    }
}
