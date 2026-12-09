<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppMessage;
use App\Models\Post;
use App\Models\PushSubscription;
use App\Models\User;
use App\Services\AppMessageService;
use App\Services\WebPushService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

/**
 * Administration → Notifications : envoi à tous les appareils, à des membres choisis (recherche ou liste
 * des membres ayant l'application), à un groupe (visiteurs / premiums ayant l'application), test et historique
 */
class AppNotificationController extends Controller
{
    /** Groupes d'envoi : audience => [rôle, libellé] */
    public const GROUPS = [
        'group_visitors' => ['visitor', 'Tous les visiteurs ayant l\'application'],
        'group_premium' => ['user', 'Tous les membres Premium ayant l\'application'],
    ];

    public function index(Request $request, WebPushService $push): View
    {
        $this->checkAdminAccess();

        // Membres présélectionnés (ex. depuis Administration → Utilisateurs)
        $preselected = User::whereIn('id', (array) $request->input('user_ids', []))
            ->withCount('pushSubscriptions')->get(['id', 'name', 'email']);

        // Membres ayant l'application (au moins un appareil avec les notifications activées)
        $appUsers = User::whereHas('pushSubscriptions')
            ->with(['role', 'pushSubscriptions' => fn ($q) => $q->select('id', 'user_id', 'user_agent', 'created_at')->oldest()])
            ->orderBy('first_name')->orderBy('name')
            ->get(['id', 'name', 'first_name', 'last_name', 'email', 'role_id']);

        return view('admin.app-notifications.index', [
            'configured' => $push->isConfigured(),
            'devices' => PushSubscription::count(),
            'memberDevices' => PushSubscription::whereNotNull('user_id')->count(),
            'messages' => AppMessage::with('sender')->withCount('recipients')
                ->where(fn ($q) => $q->where('audience', AppMessage::AUDIENCE_ALL)->orHas('recipients'))
                ->latest()->paginate(15),
            'preselected' => $preselected,
            'appUsers' => $appUsers,
            'groups' => collect(self::GROUPS)->map(fn ($g) => ['label' => $g[1], 'count' => $this->groupQuery($g[0])->count()]),
            'quickLinks' => $this->quickLinks(),
            'myDevices' => $request->user()->pushSubscriptions()->count(),
        ]);
    }

    public function store(Request $request, AppMessageService $messages): RedirectResponse
    {
        $this->checkAdminAccess();

        $data = $request->validate($this->rules() + [
            'audience' => ['required', 'in:all,members,app,' . implode(',', array_keys(self::GROUPS))],
            'user_ids' => ['required_if:audience,members,app', 'array'],
            'user_ids.*' => ['integer', 'exists:users,id'],
        ], $this->messages());

        $url = $this->absoluteUrl($data['url'] ?? null);

        // Destinataires selon le choix
        $recipients = match ($data['audience']) {
            'all' => null,
            'members', 'app' => User::whereIn('id', $data['user_ids'])->get(),
            default => $this->groupQuery(self::GROUPS[$data['audience']][0])->get(),
        };

        if ($recipients !== null && $recipients->isEmpty()) {
            return back()->withInput()->withErrors(['audience' => 'Aucun membre dans ce groupe pour le moment.']);
        }

        $message = $recipients === null
            ? $messages->sendToAll($data['title'], $data['body'], $url, 'manual', null, $request->user())
            : $messages->sendToUsers($recipients, $data['title'], $data['body'], $url, 'manual', null, $request->user());

        return redirect()->route('admin.app-notifications.index')->with('success',
            "Message envoyé : {$message->push_sent} notification(s) reçue(s) par les appareils"
            . ($message->push_failed ? ", {$message->push_failed} échec(s)" : '')
            . ($recipients !== null ? ", message ajouté dans l'espace de {$recipients->count()} membre(s)." : '.'));
    }

    /**
     * Test : envoie la notification seulement sur les appareils de l'administrateur connecté
     * (rien n'est enregistré dans l'historique ni dans la cloche des membres)
     */
    public function test(Request $request, WebPushService $push): RedirectResponse
    {
        $this->checkAdminAccess();

        $data = $request->validate($this->rules(), $this->messages());
        $devices = $request->user()->pushSubscriptions()->get();

        if ($devices->isEmpty()) {
            return back()->withInput()->with('error',
                'Aucun appareil : activez d\'abord les notifications sur votre téléphone (Mon espace → Messages ou tableau de bord de l\'application).');
        }

        $message = new AppMessage([
            'title' => '[Test] ' . $data['title'],
            'body' => $data['body'],
            'url' => $this->absoluteUrl($data['url'] ?? null),
        ]);
        $result = $push->send($message, $devices);

        return back()->withInput()->with('success',
            "Test envoyé sur vos appareils : {$result['sent']} reçu(s)" . ($result['failed'] ? ", {$result['failed']} échec(s)" : '') . '.');
    }

    /**
     * Recherche de membres (nom ou e-mail) pour le choix des destinataires ;
     * avec app=1 : seulement ceux qui ont l'application (notifications activées)
     */
    public function searchUsers(Request $request): JsonResponse
    {
        $this->checkAdminAccess();

        $term = trim((string) $request->input('q'));
        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }

        $users = User::where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 'deleted'))
            ->where(fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")
                ->orWhere('first_name', 'like', "%{$term}%")->orWhere('last_name', 'like', "%{$term}%"))
            ->when($request->boolean('app'), fn ($q) => $q->whereHas('pushSubscriptions'))
            ->withCount('pushSubscriptions')
            ->orderBy('name')->limit(15)->get(['id', 'name', 'email']);

        return response()->json($users->map(fn ($u) => [
            'id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'devices' => $u->push_subscriptions_count,
        ]));
    }

    /** Membres d'un rôle ayant au moins un appareil abonné */
    private function groupQuery(string $role): Builder
    {
        return User::whereHas('pushSubscriptions')->whereHas('role', fn ($q) => $q->where('slug', $role));
    }

    /** Liens rapides vers des pages du site (chemins relatifs) */
    private function quickLinks(): array
    {
        $links = [];
        foreach ([
            'Accueil du site' => 'home',
            'Tarifs / Passer Premium' => 'payments.index',
            'Articles dossiers' => 'public.index',
            'Fiches techniques' => 'public.fiches.index',
            'Vidéos' => 'public.videos.index',
            'Séances & plans' => 'public.workouts.index',
            'Outils' => 'tools.index',
            'Documents & eBooks' => 'ebook.index',
            'Mon espace (tableau de bord)' => 'user.dashboard',
            'Mes messages' => 'user.messages',
        ] as $label => $route) {
            if (Route::has($route)) {
                $links[$label] = route($route, [], false);
            }
        }

        // Dernier article publié
        $article = Post::where('status', 'published')->whereNotNull('published_at')->latest('published_at')->first();
        if ($article) {
            $links['Dernier article : ' . str($article->name)->stripTags()->limit(40)] = route('public.show', $article, false);
        }

        return $links;
    }

    private function absoluteUrl(?string $url): ?string
    {
        // Lien relatif → adresse complète du site
        return filled($url) && str_starts_with($url, '/') ? url($url) : $url;
    }

    private function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:80'],
            'body' => ['required', 'string', 'max:300'],
            'url' => ['nullable', 'string', 'max:500', 'regex:#^(/|https?://)#'],
        ];
    }

    private function messages(): array
    {
        return [
            'user_ids.required_if' => 'Choisissez au moins un membre.',
            'url.regex' => 'Le lien doit commencer par / (page du site) ou par https://',
        ];
    }

    private function checkAdminAccess(): void
    {
        if (!auth()->user()?->hasRole('admin')) {
            abort(403, 'Accès réservé aux administrateurs');
        }
    }
}
