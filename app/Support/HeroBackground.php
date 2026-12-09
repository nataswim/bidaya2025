<?php

namespace App\Support;

use App\Models\Video;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Arrière-plan des bandeaux de titre des rubriques, catégories et sous-catégories :
 * vidéo du serveur (envoi direct ou vidéo du module Vidéos), vidéo YouTube, ou couleur.
 * Colonnes : hero_video_type (server | youtube | default | null), hero_video (chemin ou identifiant), hero_color (#rrggbb).
 * « default » (pages principales seulement) = vidéo du site prévue dans HeroBackground::PAGES.
 */
class HeroBackground
{
    /** Dossier des vidéos envoyées depuis les formulaires (disque public) */
    public const DIR = 'bandeaux';

    /** Taille maximale d'une vidéo envoyée, en Ko (30 Mo) */
    public const MAX_KB = 30720;

    /** Couleur standard de chaque rubrique (couleur du texte de la rubrique dans le menu du haut) */
    public const COLORS = [
        'posts' => '#0b5ed7',
        'fiches' => '#137a4b',
        'videos' => '#b02a37',
        'workouts' => '#00737f',
        'downloads' => '#975500',
        'exercices' => '#6a3fb5',
        'catalogue' => '#4b6614',
    ];

    /** Pages principales modifiables : clé => [libellé, rubrique, vidéo par défaut, route] */
    public const PAGES = [
        'articles' => ['Dossiers (/articles)', 'posts', 'assets/images/team/nataswim-sport-training-1.mp4', 'public.index'],
        'fiches' => ['Fiches (/fiches)', 'fiches', 'assets/images/team/nataswim-sport-training-0.mp4', 'public.fiches.index'],
        'videos' => ['Vidéos (/videos)', 'videos', 'assets/images/team/nataswim-sport-training-2.mp4', 'public.videos.index'],
        'workouts' => ['Entraînements (/workouts)', 'workouts', 'assets/images/team/nataswim-sport-training-4.mp4', 'public.workouts.index'],
        'ebook' => ['Ressources (/ebook)', 'downloads', 'assets/images/team/ebooks.mp4', 'ebook.index'],
        'exercices' => ['Musculation (/exercices)', 'exercices', 'assets/images/team/MUSCULATION_NATASWIM.mp4', 'exercices.index'],
        'catalogue' => ['Veille (/catalogue)', 'catalogue', null, 'public.catalogue.index'],
    ];

    public static function defaultColor(string $rubric): string
    {
        return self::COLORS[$rubric] ?? '#034047';
    }

    /** Couleur du bandeau : celle choisie dans l'admin, sinon la couleur de la rubrique */
    public static function color(?Model $model, string $rubric): string
    {
        return $model?->hero_color ?: self::defaultColor($rubric);
    }

    /** Adresse de la vidéo du serveur, ou null */
    public static function videoUrl(?Model $model): ?string
    {
        return $model?->hero_video_type === 'server' && $model->hero_video
            ? asset('storage/' . ltrim($model->hero_video, '/'))
            : null;
    }

    /** Identifiant YouTube, ou null */
    public static function youtubeId(?Model $model): ?string
    {
        return $model?->hero_video_type === 'youtube' && $model->hero_video ? $model->hero_video : null;
    }

    /** Adresse YouTube (sans cookies) pour un arrière-plan muet, en boucle, sans commandes */
    public static function youtubeEmbed(string $id): string
    {
        return 'https://www.youtube-nocookie.com/embed/' . $id . '?' . http_build_query([
            'autoplay' => 1, 'mute' => 1, 'loop' => 1, 'playlist' => $id, 'controls' => 0,
            'playsinline' => 1, 'rel' => 0, 'modestbranding' => 1, 'disablekb' => 1, 'iv_load_policy' => 3,
        ]);
    }

    /** Lit l'identifiant d'une vidéo YouTube dans un lien (watch, youtu.be, embed, shorts) ou un identifiant seul */
    public static function parseYoutube(?string $value): ?string
    {
        $value = trim((string) $value);
        if (preg_match('~^[A-Za-z0-9_-]{11}$~', $value)) {
            return $value;
        }
        if (preg_match('~(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $value, $m)) {
            return $m[1];
        }

        return null;
    }

    /** Vidéos envoyées sur le serveur dans le module Vidéos (choix possible pour un bandeau) */
    public static function libraryVideos(): Collection
    {
        return Video::where('type', 'upload')->whereNotNull('file_path')->orderBy('title')->get(['id', 'title', 'file_path']);
    }

    /**
     * Valide les champs du bloc « Arrière-plan du titre ».
     * Renvoie [] si le formulaire ne contient pas ce bloc (rien ne change alors).
     */
    public static function validate(Request $request): array
    {
        if (! $request->has('hero_type')) {
            return [];
        }

        $data = $request->validate([
            'hero_type' => ['required', 'in:keep,default,none,upload,library,youtube'],
            'hero_file' => ['nullable', 'required_if:hero_type,upload', 'file', 'mimetypes:video/mp4,video/webm', 'max:' . self::MAX_KB],
            'hero_library' => ['nullable', 'required_if:hero_type,library', 'integer', 'exists:videos,id'],
            'hero_youtube' => ['nullable', 'required_if:hero_type,youtube', 'string', 'max:300'],
            'hero_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ], [
            'hero_file.required_if' => 'Choisissez le fichier vidéo à envoyer.',
            'hero_file.mimetypes' => 'La vidéo doit être au format MP4 ou WebM.',
            'hero_file.max' => 'La vidéo ne doit pas dépasser 30 Mo.',
            'hero_library.required_if' => 'Choisissez une vidéo dans la liste.',
            'hero_youtube.required_if' => 'Collez le lien de la vidéo YouTube.',
            'hero_color.regex' => 'La couleur doit être au format #rrggbb.',
        ]);

        if ($data['hero_type'] === 'youtube' && ! self::parseYoutube($data['hero_youtube'] ?? null)) {
            throw ValidationException::withMessages(['hero_youtube' => 'Lien YouTube non reconnu (ex. https://www.youtube.com/watch?v=…).']);
        }

        if ($data['hero_type'] === 'library') {
            $video = Video::where('type', 'upload')->whereNotNull('file_path')->find($data['hero_library']);
            if (! $video) {
                throw ValidationException::withMessages(['hero_library' => 'Cette vidéo n\'est pas un fichier du serveur.']);
            }
            $data['library_path'] = $video->file_path;
        }

        return $data;
    }

    /** Enregistre l'arrière-plan validé sur la catégorie (ou la page principale) */
    public static function apply(Model $model, array $data, Request $request): void
    {
        if ($data === []) {
            return;
        }

        $old = $model->hero_video_type === 'server' ? $model->hero_video : null;
        $attributes = ['hero_color' => $data['hero_color'] ?? null];

        switch ($data['hero_type']) {
            case 'none':
                $attributes += ['hero_video_type' => null, 'hero_video' => null];
                break;
            case 'default':
                // Pages principales : vidéo du site prévue dans le code (HeroBackground::PAGES)
                $attributes += ['hero_video_type' => 'default', 'hero_video' => null];
                break;
            case 'upload':
                $attributes += ['hero_video_type' => 'server', 'hero_video' => $request->file('hero_file')->store(self::DIR, 'public')];
                break;
            case 'library':
                $attributes += ['hero_video_type' => 'server', 'hero_video' => $data['library_path']];
                break;
            case 'youtube':
                $attributes += ['hero_video_type' => 'youtube', 'hero_video' => self::parseYoutube($data['hero_youtube'])];
                break;
            // keep : la vidéo actuelle ne change pas, seule la couleur est enregistrée
        }

        $model->forceFill($attributes)->save();

        // Ancien fichier envoyé pour un bandeau et remplacé : supprimé (jamais les vidéos du module Vidéos)
        if ($old && $old !== $model->hero_video && str_starts_with($old, self::DIR . '/')) {
            Storage::disk('public')->delete($old);
        }
    }
}
