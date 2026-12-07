<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppMessage;
use App\Models\PushSubscription;
use App\Models\User;
use App\Services\AppMessageService;
use App\Services\WebPushService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Administration → Notifications : envoi à tous les appareils ou à des membres choisis, historique
 */
class AppNotificationController extends Controller
{
    public function index(Request $request, WebPushService $push): View
    {
        $this->checkAdminAccess();

        // Membres présélectionnés (ex. depuis Administration → Utilisateurs)
        $preselected = User::whereIn('id', (array) $request->input('user_ids', []))
            ->withCount('pushSubscriptions')->get(['id', 'name', 'email']);

        return view('admin.app-notifications.index', [
            'configured' => $push->isConfigured(),
            'devices' => PushSubscription::count(),
            'memberDevices' => PushSubscription::whereNotNull('user_id')->count(),
            'messages' => AppMessage::with('sender')->withCount('recipients')
                ->where(fn ($q) => $q->where('audience', AppMessage::AUDIENCE_ALL)->orHas('recipients'))
                ->latest()->paginate(15),
            'preselected' => $preselected,
        ]);
    }

    public function store(Request $request, AppMessageService $messages): RedirectResponse
    {
        $this->checkAdminAccess();

        $data = $request->validate([
            'title' => ['required', 'string', 'max:80'],
            'body' => ['required', 'string', 'max:300'],
            'url' => ['nullable', 'string', 'max:500', 'regex:#^(/|https?://)#'],
            'audience' => ['required', 'in:all,members'],
            'user_ids' => ['required_if:audience,members', 'array'],
            'user_ids.*' => ['integer', 'exists:users,id'],
        ], [
            'user_ids.required_if' => 'Choisissez au moins un membre.',
            'url.regex' => 'Le lien doit commencer par / (page du site) ou par https://',
        ]);

        // Lien relatif → adresse complète du site
        $url = filled($data['url'] ?? null) && str_starts_with($data['url'], '/') ? url($data['url']) : ($data['url'] ?? null);

        $message = $data['audience'] === 'all'
            ? $messages->sendToAll($data['title'], $data['body'], $url, 'manual', null, $request->user())
            : $messages->sendToUsers(User::whereIn('id', $data['user_ids'])->get(), $data['title'], $data['body'], $url, 'manual', null, $request->user());

        return redirect()->route('admin.app-notifications.index')->with('success',
            "Message envoyé : {$message->push_sent} notification(s) reçue(s) par les appareils"
            . ($message->push_failed ? ", {$message->push_failed} échec(s)" : '')
            . ($data['audience'] === 'members' ? ', message ajouté dans l\'espace des membres choisis.' : '.'));
    }

    /**
     * Recherche de membres (nom ou e-mail) pour le choix des destinataires
     */
    public function searchUsers(Request $request): JsonResponse
    {
        $this->checkAdminAccess();

        $term = trim((string) $request->input('q'));
        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }

        $users = User::where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 'deleted'))
            ->where(fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"))
            ->withCount('pushSubscriptions')
            ->orderBy('name')->limit(15)->get(['id', 'name', 'email']);

        return response()->json($users->map(fn ($u) => [
            'id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'devices' => $u->push_subscriptions_count,
        ]));
    }

    private function checkAdminAccess(): void
    {
        if (!auth()->user()?->hasRole('admin')) {
            abort(403, 'Accès réservé aux administrateurs');
        }
    }
}
