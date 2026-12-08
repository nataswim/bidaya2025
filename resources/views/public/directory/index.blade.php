@extends('layouts.public')

{{-- Annuaire : bas de page simple « Retour à l'accueil » (comme les pages Outils) --}}
@section('simple_footer', '1')

@section('title', 'Annuaire de liens utiles – natation, entraînement, sciences du sport')
@section('meta_description', 'Annuaire de liens utiles sélectionnés et notés par Nataswim : technique de nage, entraînement, préparation physique, recherche, coaching, logiciels, fédérations, médias et matériel.')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/annuaire.css') . '?v=' . filemtime(public_path('css/annuaire.css')) }}">
@endpush

@section('content')
<section class="py-4 text-white text-center nataswim-titre3">
    <div class="container-lg">
        <h1 class="fw-bold mb-2">Annuaire de liens utiles</h1>
        <p class="lead mb-0">Les meilleurs sites sur la natation et le sport, sélectionnés et notés par Nataswim.</p>
    </div>
</section>

<section class="py-5 bg-light">
    <div class="container-lg">
        <nav aria-label="Fil d'Ariane" class="mb-3">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('tools.index') }}">Outils</a></li>
                <li class="breadcrumb-item active" aria-current="page">Annuaire</li>
            </ol>
        </nav>

        <div class="dir-toolbar mb-4">
            <input type="search" id="dirSearch" class="form-control dir-search" placeholder="Rechercher une catégorie ou une thématique…" aria-label="Rechercher dans l'annuaire">
            @include('public.directory.partials.propose-button')
        </div>

        @if ($categories->isEmpty())
            <p class="text-muted">L'annuaire est en cours de préparation.</p>
        @else
            <div class="row g-4" id="dirCats">
                @foreach ($categories as $category)
                    <div class="col-md-6 col-lg-4 dir-item" data-search="{{ \Illuminate\Support\Str::lower($category->name . ' ' . $category->description . ' ' . $category->subcategories->pluck('name')->join(' ')) }}">
                        <article class="dir-cat">
                            <div class="dir-cat__body">
                                <h2 class="dir-cat__title"><a href="{{ route('directory.category', $category) }}">{{ $category->name }}</a></h2>
                                @if ($category->description)
                                    <p class="dir-cat__desc">{{ $category->description }}</p>
                                @endif
                                <ul class="dir-cat__subs">
                                    @foreach ($category->subcategories as $sub)
                                        <li><span>{{ $sub->name }}</span><span class="text-muted">{{ $sub->links_count }}</span></li>
                                    @endforeach
                                </ul>
                            </div>
                            <div class="dir-cat__foot">{{ $category->links_total }} {{ $category->links_total > 1 ? 'liens' : 'lien' }} →</div>
                        </article>
                    </div>
                @endforeach
            </div>
            <p class="text-muted mt-3 d-none" id="dirEmpty">Aucune catégorie ne correspond à votre recherche.</p>
        @endif
    </div>
</section>
@endsection

@push('scripts')
<script>
// Filtre instantané des catégories
(() => {
    const input = document.getElementById('dirSearch');
    if (!input) return;
    const items = [...document.querySelectorAll('#dirCats .dir-item')];
    const norm = s => s.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
    input.addEventListener('input', () => {
        const q = norm(input.value.trim());
        let shown = 0;
        items.forEach(el => { const ok = !q || norm(el.dataset.search).includes(q); el.classList.toggle('d-none', !ok); shown += ok; });
        document.getElementById('dirEmpty')?.classList.toggle('d-none', shown > 0);
    });
})();
</script>
@endpush
