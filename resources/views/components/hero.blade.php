{{-- Bandeau de titre compact (300 px) des catégories et sous-catégories : fond vidéo ou couleur + contenu --}}
@props(['hero' => null, 'rubric' => 'posts'])
<section {{ $attributes->merge(['class' => 'nh-hero']) }}>
    <x-hero-media :hero="$hero" :rubric="$rubric" />
    <div class="nh-hero-content">{{ $slot }}</div>
</section>
