<?php

namespace Tests\Feature;

use App\Models\AppMessage;
use App\Models\Post;
use App\Models\PushSubscription;
use App\Models\Role;
use App\Models\User;
use App\Services\AccountDeletionService;
use App\Services\WebPushService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Lot 36 : notifications de l'application (abonnement des appareils, envoi admin, cloche, envois automatiques).
 * L'envoi réel est remplacé par un faux service qui note les appareils visés.
 */
class AppNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private FakeWebPushService $push;

    protected function setUp(): void
    {
        parent::setUp();
        $this->push = new FakeWebPushService();
        $this->app->instance(WebPushService::class, $this->push);
    }

    private function userWithRole(string $slug, array $attributes = []): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => $slug, 'display_name' => ucfirst($slug)]);

        return User::factory()->create(array_merge(['role_id' => $role->id], $attributes));
    }

    private function device(?User $user = null, string $id = null): PushSubscription
    {
        $endpoint = 'https://push.example.com/send/' . ($id ?? uniqid());

        return PushSubscription::create([
            'user_id' => $user?->id, 'endpoint' => $endpoint, 'endpoint_hash' => PushSubscription::hashEndpoint($endpoint),
            'public_key' => 'cle', 'auth_token' => 'auth',
        ]);
    }

    private function subscription(string $endpoint): array
    {
        return ['endpoint' => $endpoint, 'keys' => ['p256dh' => 'BPubliqueDeTest', 'auth' => 'secretDeTest'], 'contentEncoding' => 'aes128gcm'];
    }

    public function test_un_visiteur_non_connecte_peut_abonner_son_appareil_puis_le_rattacher_a_son_compte(): void
    {
        $endpoint = 'https://fcm.googleapis.com/fcm/send/abc';

        $this->postJson(route('push.subscribe'), $this->subscription($endpoint))->assertOk();
        $this->assertNull(PushSubscription::first()->user_id);

        $member = $this->userWithRole('visitor');
        $this->actingAs($member)->postJson(route('push.subscribe'), $this->subscription($endpoint))->assertOk();

        $this->assertSame(1, PushSubscription::count());
        $this->assertSame($member->id, PushSubscription::first()->user_id);

        $this->deleteJson(route('push.unsubscribe'), ['endpoint' => $endpoint])->assertOk();
        $this->assertSame(0, PushSubscription::count());
    }

    public function test_un_abonnement_invalide_est_refuse(): void
    {
        $this->postJson(route('push.subscribe'), $this->subscription('http://pas-securise.test/x'))->assertUnprocessable();
        $this->postJson(route('push.subscribe'), ['endpoint' => 'https://push.example.com/x'])->assertUnprocessable();
    }

    public function test_l_admin_envoie_a_tous_les_appareils(): void
    {
        $this->device(null, 'visiteur');
        $this->device($this->userWithRole('user'), 'membre');

        $this->actingAs($this->userWithRole('admin'))
            ->post(route('admin.app-notifications.store'), [
                'audience' => 'all', 'title' => 'Stage de Noël', 'body' => 'Inscriptions ouvertes', 'url' => '/articles',
            ])
            ->assertRedirect(route('admin.app-notifications.index'))
            ->assertSessionHas('success');

        $message = AppMessage::firstOrFail();
        $this->assertSame('all', $message->audience);
        $this->assertSame(url('/articles'), $message->url);
        $this->assertSame(2, $this->push->lastCount);
        $this->assertSame(2, $message->push_sent);
    }

    public function test_l_admin_envoie_a_des_membres_choisis(): void
    {
        $lea = $this->userWithRole('user');
        $paul = $this->userWithRole('visitor');
        $autre = $this->userWithRole('user');
        $this->device($lea);
        $this->device($autre);

        $this->actingAs($this->userWithRole('admin'))
            ->post(route('admin.app-notifications.store'), [
                'audience' => 'members', 'user_ids' => [$lea->id, $paul->id], 'title' => 'Bravo', 'body' => 'Belle séance !',
            ])->assertRedirect();

        $message = AppMessage::firstOrFail();
        $this->assertEqualsCanonicalizing([$lea->id, $paul->id], $message->recipients->pluck('id')->all());
        // Seul l'appareil de Léa est visé ; Paul (sans appareil) aura le message dans sa cloche
        $this->assertSame(1, $this->push->lastCount);
    }

    public function test_les_membres_sont_obligatoires_pour_un_envoi_cible_et_l_editeur_n_a_pas_acces(): void
    {
        $this->actingAs($this->userWithRole('admin'))
            ->post(route('admin.app-notifications.store'), ['audience' => 'members', 'title' => 'T', 'body' => 'B'])
            ->assertSessionHasErrors('user_ids');

        $this->actingAs($this->userWithRole('editor'))
            ->get(route('admin.app-notifications.index'))
            ->assertForbidden();
    }

    public function test_la_recherche_de_membres(): void
    {
        $this->userWithRole('user', ['name' => 'Léa Nageuse', 'email' => 'lea@example.com']);

        $this->actingAs($this->userWithRole('admin'))
            ->getJson(route('admin.app-notifications.users', ['q' => 'Nageuse']))
            ->assertOk()
            ->assertJsonFragment(['email' => 'lea@example.com']);
    }

    public function test_la_cloche_affiche_les_messages_du_membre_puis_les_marque_lus(): void
    {
        $lea = $this->userWithRole('user', ['created_at' => now()->subDays(10)]);
        $paul = $this->userWithRole('user');
        $service = app(\App\Services\AppMessageService::class);
        $service->sendToAll('Annonce générale', 'Pour tous');
        $service->sendToUsers([$lea], 'Message pour Léa', 'Perso');
        $service->sendToUsers([$paul], 'Message pour Paul', 'Perso');

        $this->actingAs($lea)->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('mbr-bell-count', false)
            ->assertSee('2 non lu(s)', false);

        $this->actingAs($lea)->get(route('user.messages'))
            ->assertOk()
            ->assertSee('Annonce générale')
            ->assertSee('Message pour Léa')
            ->assertDontSee('Message pour Paul');

        $this->assertSame(0, AppMessage::unreadCountFor($lea->fresh()));
    }

    public function test_un_nouvel_article_est_annonce_une_seule_fois(): void
    {
        $this->device();
        $post = Post::create(['name' => 'Bien nager le crawl', 'slug' => 'crawl', 'status' => 'published', 'published_at' => now()->subMinutes(5)]);
        Post::create(['name' => 'Brouillon', 'slug' => 'brouillon', 'status' => 'draft', 'published_at' => now()->subMinutes(5)]);
        Post::create(['name' => 'Ancien', 'slug' => 'ancien', 'status' => 'published', 'published_at' => now()->subDays(3)]);

        $this->artisan('articles:notify-new')->assertSuccessful();
        $this->artisan('articles:notify-new')->assertSuccessful();

        $this->assertSame(1, AppMessage::where('kind', 'article')->count());
        $message = AppMessage::where('kind', 'article')->first();
        $this->assertSame('Bien nager le crawl', $message->body);
        $this->assertSame(route('public.show', $post), $message->url);
    }

    public function test_plusieurs_articles_d_un_coup_donnent_un_seul_message(): void
    {
        foreach (range(1, 4) as $i) {
            Post::create(['name' => "Article {$i}", 'slug' => "a{$i}", 'status' => 'published', 'published_at' => now()->subMinutes($i)]);
        }

        $this->artisan('articles:notify-new')->assertSuccessful();
        $this->artisan('articles:notify-new')->assertSuccessful();

        $this->assertSame(1, $this->push->calls);
        $this->assertSame(1, AppMessage::where('kind', 'article')->where('audience', 'all')->count());
        $this->assertSame('4 nouveaux articles', AppMessage::where('audience', 'all')->value('title'));
    }

    public function test_le_rappel_de_fin_de_premium_arrive_aussi_dans_l_application(): void
    {
        Mail::fake();
        $lea = $this->userWithRole('user', ['premium_until' => now()->addDays(3)]);
        $this->device($lea);

        $this->artisan('premium:remind')->assertSuccessful();

        $message = AppMessage::where('kind', 'premium')->firstOrFail();
        $this->assertSame([$lea->id], $message->recipients->pluck('id')->all());
        $this->assertSame(1, $this->push->lastCount);
    }

    public function test_la_suppression_du_compte_retire_ses_appareils(): void
    {
        $lea = $this->userWithRole('visitor');
        $this->device($lea);

        app(AccountDeletionService::class)->delete($lea);

        $this->assertSame(0, PushSubscription::count());
    }

    public function test_depuis_les_utilisateurs_l_admin_peut_notifier_une_selection(): void
    {
        $admin = $this->userWithRole('admin');
        $lea = $this->userWithRole('user', ['name' => 'Léa Sélection']);

        $this->actingAs($admin)->get(route('admin.users.index'))->assertSee('Notifier la sélection');
        $this->actingAs($admin)->get(route('admin.app-notifications.index', ['user_ids' => [$lea->id]]))
            ->assertOk()
            ->assertSee('Léa Sélection')
            ->assertSee('value="' . $lea->id . '"', false);
    }
}

/**
 * Faux envoi : compte les appareils visés sans rien envoyer
 */
class FakeWebPushService extends WebPushService
{
    public int $calls = 0;
    public int $lastCount = 0;

    public function isConfigured(): bool
    {
        return true;
    }

    public function send(AppMessage $message, Collection $subscriptions): array
    {
        $this->calls++;
        $this->lastCount = $subscriptions->count();

        return ['sent' => $subscriptions->count(), 'failed' => 0];
    }
}
