<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Message envoyé par l'application : notification sur les appareils abonnés
 * et message dans la cloche de l'espace membre.
 */
class AppMessage extends Model
{
    public const AUDIENCE_ALL = 'all';
    public const AUDIENCE_MEMBERS = 'members';

    protected $fillable = ['title', 'body', 'url', 'audience', 'kind', 'subject_type', 'subject_id', 'sent_by', 'push_sent', 'push_failed'];

    public function recipients(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'app_message_user');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Messages visibles par un membre : envois à tous (depuis son inscription) et envois qui lui sont adressés
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->where(function ($q) use ($user) {
            $q->where(fn ($all) => $all->where('audience', self::AUDIENCE_ALL)->where('created_at', '>=', $user->created_at))
                ->orWhereHas('recipients', fn ($r) => $r->where('users.id', $user->id));
        });
    }

    /** Nombre de messages non lus d'un membre */
    public static function unreadCountFor(User $user): int
    {
        return static::visibleTo($user)
            ->when($user->messages_read_at, fn ($q) => $q->where('created_at', '>', $user->messages_read_at))
            ->count();
    }
}
