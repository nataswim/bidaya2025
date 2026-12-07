<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Lot 33 : application installable (manifeste, icônes, service worker, page hors connexion).
 */
class PwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_manifeste_est_valide_et_ses_fichiers_existent(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('Nataswim', $manifest['short_name']);
        $this->assertSame('standalone', $manifest['display']);

        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')));
        }
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('offline.html'));
        $this->assertFileExists(public_path('images/pwa/apple-touch-icon.png'));

        // Page de départ et raccourcis : des routes qui existent vraiment
        foreach (array_merge([$manifest['start_url']], array_column($manifest['shortcuts'], 'url')) as $url) {
            $route = Route::getRoutes()->match(Request::create(parse_url($url, PHP_URL_PATH)));
            $this->assertNotSame('fallback', $route->getName() ?? '', $url);
        }
    }

    public function test_les_pages_declarent_l_application(): void
    {
        $role = Role::firstOrCreate(['slug' => 'user'], ['name' => 'user', 'display_name' => 'Premium']);

        $this->get(route('home'))->assertOk()->assertSee('manifest.webmanifest', false);
        $this->get(route('login'))->assertOk()->assertSee('manifest.webmanifest', false);
        $this->actingAs(User::factory()->create(['role_id' => $role->id]))
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('manifest.webmanifest', false)
            ->assertSee("Installer l'application", false);
    }
}
