<?php

namespace App\Services;

use App\Models\AppMessage;
use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Création des messages de l'application et envoi des notifications correspondantes.
 *  - à tous : tous les appareils abonnés (connectés ou non) + cloche de tous les membres
 *  - à des membres : leurs appareils + leur cloche (même sans notifications activées)
 */
class AppMessageService
{
    public function __construct(private WebPushService $push)
    {
    }

    public function sendToAll(string $title, string $body, ?string $url = null, string $kind = 'manual', ?Model $subject = null, ?User $sender = null): AppMessage
    {
        $message = $this->create($title, $body, $url, AppMessage::AUDIENCE_ALL, $kind, $subject, $sender);

        return $this->deliver($message, PushSubscription::query()->get());
    }

    /**
     * @param  Collection<int, User>|array<int, User>  $users
     */
    public function sendToUsers(Collection|array $users, string $title, string $body, ?string $url = null, string $kind = 'manual', ?Model $subject = null, ?User $sender = null): AppMessage
    {
        $ids = collect($users)->pluck('id')->unique()->values();
        $message = $this->create($title, $body, $url, AppMessage::AUDIENCE_MEMBERS, $kind, $subject, $sender);
        $message->recipients()->attach($ids);

        return $this->deliver($message, PushSubscription::whereIn('user_id', $ids)->get());
    }

    private function create(string $title, string $body, ?string $url, string $audience, string $kind, ?Model $subject, ?User $sender): AppMessage
    {
        return AppMessage::create([
            'title' => $title,
            'body' => $body,
            'url' => $url,
            'audience' => $audience,
            'kind' => $kind,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'sent_by' => $sender?->id,
        ]);
    }

    private function deliver(AppMessage $message, Collection $subscriptions): AppMessage
    {
        try {
            $result = $this->push->send($message, $subscriptions);
        } catch (\Throwable $e) {
            report($e); // le message reste disponible dans la cloche même si l'envoi échoue
            $result = ['sent' => 0, 'failed' => $subscriptions->count()];
        }

        $message->update(['push_sent' => $result['sent'], 'push_failed' => $result['failed']]);

        return $message;
    }
}
