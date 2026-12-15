<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Bas des articles, fiches, vidéos et séances : informations sans titres (lot 75)
 */
class PublicMetaLineTest extends TestCase
{
    use RefreshDatabase;

    public function test_article_donnees_sans_titres_et_vrai_nom_de_l_auteur(): void
    {
        $author = User::factory()->create(['first_name' => 'Hassan', 'last_name' => 'EL HAOUAT', 'name' => 'hassan']);
        $post = Post::create(['name' => 'Le crawl en 5 étapes', 'slug' => 'crawl-5-etapes', 'status' => 'published', 'visibility' => 'public',
            'published_at' => '2026-08-30 10:00:00', 'hits' => 1637, 'created_by' => $author->id]);

        $html = $this->get(route('public.show', $post))->assertOk()
            ->assertSee('30 août 2026')
            ->assertSee('Hassan EL HAOUAT')
            ->getContent();

        // Vues comptées à la française (la visite en cours peut ajouter 1)
        $this->assertMatchesRegularExpression('/1 63[78] vues/', $html);
        // Plus de titres visibles, plus de nom écrit en dur, plus de date de mise à jour
        foreach (['Nombre de vues:', 'Temps de lecture:', 'Contribution:', 'Mis à jour le:', 'Mise a jour:', 'Med H EL HAOUAT'] as $old) {
            $this->assertStringNotContainsString($old, $html);
        }
        // Plus de lien Instagram sur le nom de l'auteur (celui des réseaux sociaux du pied de page reste)
        $meta = substr($html, strpos($html, 'class="ns-meta"'), 2000);
        $this->assertStringNotContainsString('instagram.com', substr($meta, 0, strpos($meta, '</ul>')));
        // Pas de temps de lecture inventé (avant : « 5 min » par défaut)
        $this->assertStringNotContainsString('title="Temps de lecture"', $html);
        // Le titre reste lisible par les lecteurs d'écran et au survol
        $this->assertStringContainsString('<span class="visually-hidden">Nombre de vues :</span>', $html);
        $this->assertStringContainsString('title="Auteur"', $html);
    }

    public function test_article_sans_auteur_n_affiche_pas_la_ligne_auteur(): void
    {
        $post = Post::create(['name' => 'Sans auteur', 'slug' => 'sans-auteur', 'status' => 'published', 'visibility' => 'public', 'published_at' => now()]);

        $this->get(route('public.show', $post))->assertOk()->assertDontSee('title="Auteur"', false);
    }

    public function test_video_donnees_sans_titres(): void
    {
        $video = Video::create(['title' => 'Vidéo crawl', 'slug' => 'video-crawl', 'type' => 'youtube',
            'external_url' => 'https://www.youtube.com/watch?v=abc', 'is_published' => true,
            'visibility' => 'public', 'published_at' => now(), 'duration' => 125]);
        $video->forceFill(['created_at' => '2026-08-30 10:00:00'])->save();

        $this->get(route('public.videos.show', $video))->assertOk()
            ->assertSee('aria-label="Informations de la vidéo"', false)
            ->assertSee('30 août 2026')
            ->assertDontSee('il y a');
    }
}
