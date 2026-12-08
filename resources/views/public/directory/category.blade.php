@extends('layouts.public')

{{-- Annuaire : bas de page simple « Retour à l'accueil » (comme les pages Outils) --}}
@section('simple_footer', '1')

@section('title', $category->name . ' – Annuaire de liens utiles')
@section('meta_description', \Illuminate\Support\Str::limit($category->description ?: 'Sites utiles sélectionnés et notés par Nataswim : ' . $category->name, 155))

@push('styles')
<link rel="stylesheet" href="{{ asset('css/annuaire.css') . '?v=' . filemtime(public_path('css/annuaire.css')) }}">
@endpush

@section('content')
<section class="py-4 text-white text-center nataswim-titre3">
    <div class="container-lg">
        <h1 class="fw-bold mb-2">{{ $category->name }}</h1>
        @if ($category->description)
            <p class="lead mb-0">{{ $category->description }}</p>
        @endif
    </div>
</section>

<section class="py-5 bg-light">
    <div class="container-lg">
        <nav aria-label="Fil d'Ariane" class="mb-3">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('tools.index') }}">Outils</a></li>
                <li class="breadcrumb-item"><a href="{{ route('directory.index') }}">Annuaire</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ $category->name }}</li>
            </ol>
        </nav>

        <div class="dir-toolbar mb-4">
            <input type="search" id="dirSearch" class="form-control dir-search" placeholder="Rechercher un site…" aria-label="Rechercher un site dans cette catégorie">
            @include('public.directory.partials.propose-button')
        </div>

        @php $hasLinks = false; @endphp
        @foreach ($category->subcategories as $sub)
            @continue($sub->links->isEmpty())
            @php $hasLinks = true; @endphp
            <section class="dir-sub" aria-labelledby="sub-{{ $sub->id }}">
                <h2 class="dir-sub__title" id="sub-{{ $sub->id }}">{{ $sub->name }}</h2>
                <div class="row g-3">
                    @foreach ($sub->links as $link)
                        <div class="col-md-6 col-xl-4 dir-item" data-search="{{ \Illuminate\Support\Str::lower($link->title . ' ' . $link->domain . ' ' . $link->description) }}">
                            <article class="dir-link">
                                @if ($link->icon_url)
                                    <img src="{{ $link->icon_url }}" alt="" class="dir-link__icon" width="36" height="36" loading="lazy">
                                @else
                                    <span class="dir-link__icon dir-link__icon--default" aria-hidden="true"><i class="fas fa-globe"></i></span>
                                @endif
                                <div class="min-w-0">
                                    <a href="{{ route('directory.go', $link) }}" class="dir-link__title" target="_blank" rel="noopener nofollow">{{ $link->title }}</a>
                                    <div class="dir-link__domain">{{ $link->domain }}</div>
                                    @if ($link->description)
                                        <p class="dir-link__desc">{{ $link->description }}</p>
                                    @endif
                                    @include('public.directory.partials.stars', ['stars' => $link->stars])
                                </div>
                            </article>
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach

        @unless ($hasLinks)
            <p class="text-muted">Aucun lien pour le moment dans cette catégorie.</p>
        @endunless
        <p class="text-muted d-none" id="dirEmpty">Aucun site ne correspond à votre recherche.</p>

        @if ($others->isNotEmpty())
            <div class="dir-others mt-4">
                <h2 class="h6 fw-bold mb-2">Autres catégories</h2>
                @foreach ($others as $other)
                    <a href="{{ route('directory.category', $other) }}">{{ $other->name }}</a>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endsection

@push('scripts')
<script>
// Filtre instantané des sites ; une sous-catégorie sans résultat est masquée
(() => {
    const input = document.getElementById('dirSearch');
    if (!input) return;
    const norm = s => s.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
    input.addEventListener('input', () => {
        const q = norm(input.value.trim());
        let shown = 0;
        document.querySelectorAll('.dir-sub').forEach(sub => {
            let inSub = 0;
            sub.querySelectorAll('.dir-item').forEach(el => { const ok = !q || norm(el.dataset.search).includes(q); el.classList.toggle('d-none', !ok); inSub += ok; });
            sub.classList.toggle('d-none', inSub === 0);
            shown += inSub;
        });
        document.getElementById('dirEmpty').classList.toggle('d-none', shown > 0 || !q);
    });
})();
</script>
@endpush
