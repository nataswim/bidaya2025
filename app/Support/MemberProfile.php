<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Str;

/**
 * Profil du membre déduit de ce qu'il a coché à l'inscription (champ « bio ») :
 *   - coach    : Entraîneur / Coach, Enseignant / Professeur (ou mots équivalents)
 *   - sportif  : tous les autres (nageur, triathlète, autre…)
 */
class MemberProfile
{
    public const COACH = 'coach';
    public const SPORTIF = 'sportif';

    /** Mots qui désignent un entraîneur ou un enseignant (sans accents, en minuscules) */
    private const COACH_WORDS = ['entraineur', 'coach', 'enseignant', 'professeur', 'educateur', 'moniteur', 'maitre-nageur', 'maitre nageur'];

    public static function of(?User $user): string
    {
        $bio = Str::lower(Str::ascii((string) $user?->bio));

        return Str::contains($bio, self::COACH_WORDS) ? self::COACH : self::SPORTIF;
    }

    public static function label(string $profile): string
    {
        return $profile === self::COACH ? 'Espace entraîneur' : 'Espace sportif';
    }
}
