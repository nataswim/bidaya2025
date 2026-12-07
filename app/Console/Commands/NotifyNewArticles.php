<?php

namespace App\Console\Commands;

use App\Models\AppMessage;
use App\Models\Post;
use App\Services\AppMessageService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Annonce les articles publiés récemment à tous les abonnés (une seule fois par article).
 * Lancée toutes les 15 minutes : prend aussi en compte les articles programmés.
 */
class NotifyNewArticles extends Command
{
    /** Articles publiés depuis moins de… (heures) */
    public const WINDOW_HOURS = 2;

    /** Au-delà, un seul message groupé est envoyé */
    public const MAX_SEPARATE = 2;

    protected $signature = 'articles:notify-new';

    protected $description = 'Envoie une notification pour chaque nouvel article publié';

    public function handle(AppMessageService $messages): int
    {
        $alreadyNotified = AppMessage::where('kind', 'article')
            ->where('subject_type', (new Post)->getMorphClass())
            ->pluck('subject_id');

        $posts = Post::where('status', 'published')
            ->whereNotNull('published_at')
            ->whereBetween('published_at', [now()->subHours(self::WINDOW_HOURS), now()])
            ->whereNotIn('id', $alreadyNotified)
            ->orderBy('published_at')
            ->get();

        if ($posts->isEmpty()) {
            return self::SUCCESS;
        }

        if ($posts->count() > self::MAX_SEPARATE) {
            // Plusieurs articles d'un coup : un seul message, chaque article est marqué comme annoncé
            $first = $messages->sendToAll(
                $posts->count() . ' nouveaux articles',
                'De nouveaux articles viennent d\'être publiés sur Nataswim.',
                route('public.index'),
                'article',
                $posts->first()
            );
            foreach ($posts->skip(1) as $post) {
                AppMessage::create([
                    'title' => $first->title, 'body' => $first->body, 'url' => $first->url,
                    'audience' => AppMessage::AUDIENCE_MEMBERS, // aucun destinataire : sert seulement de marqueur
                    'kind' => 'article', 'subject_type' => $post->getMorphClass(), 'subject_id' => $post->id,
                ]);
            }
        } else {
            foreach ($posts as $post) {
                $messages->sendToAll(
                    'Nouvel article',
                    Str::limit(trim(html_entity_decode(strip_tags((string) $post->name))), 110),
                    route('public.show', $post),
                    'article',
                    $post
                );
            }
        }

        $this->info($posts->count() . ' article(s) annoncé(s).');

        return self::SUCCESS;
    }
}
