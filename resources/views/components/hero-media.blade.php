{{-- Fond d'un bandeau de titre : vidéo du serveur, vidéo YouTube ou couleur (voir App\Support\HeroBackground).
     $hero : catégorie / sous-catégorie / PageHero (ou null) ; $rubric : clé de couleur ;
     $defaultVideo : vidéo du site utilisée tant qu'une page principale n'a pas été réglée dans l'admin ;
     $overlay : voile sombre (les pages principales gardent leur propre mise en page, sans voile). --}}
@props(['hero' => null, 'rubric' => 'posts', 'defaultVideo' => null, 'overlay' => true])
@php
    use App\Support\HeroBackground;
    $videoUrl = HeroBackground::videoUrl($hero);
    $youtubeId = HeroBackground::youtubeId($hero);
    // Page principale jamais réglée, ou réglée sur « vidéo du site par défaut »
    if ($defaultVideo && (! ($hero?->exists ?? false) || $hero->hero_video_type === 'default')) {
        $videoUrl = asset($defaultVideo);
    }
    $color = HeroBackground::color($hero, $rubric);
@endphp
<div class="nh-hero-color" style="background: {{ $color }};" aria-hidden="true"></div>
@if ($videoUrl)
    <video class="nh-hero-media" autoplay muted loop playsinline preload="metadata" aria-hidden="true">
        <source src="{{ $videoUrl }}" type="{{ str_ends_with(strtolower($videoUrl), '.webm') ? 'video/webm' : 'video/mp4' }}">
    </video>
@elseif ($youtubeId)
    <div class="nh-hero-media nh-hero-yt" aria-hidden="true">
        <iframe src="{{ HeroBackground::youtubeEmbed($youtubeId) }}" title="Vidéo d'arrière-plan" tabindex="-1"
                allow="autoplay; encrypted-media; picture-in-picture" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>
    </div>
@endif
@if ($overlay && ($videoUrl || $youtubeId))
    {{-- Voile sombre pour la lisibilité du titre --}}
    <div class="nh-hero-overlay" aria-hidden="true"></div>
@endif
