@extends('layouts.public')

@section('title', $brand->name . ' – Boutique Nataswim')
@section('meta_description', \Illuminate\Support\Str::limit(trim(strip_tags((string) $brand->description)) ?: 'Les produits ' . $brand->name . ' sélectionnés par Nataswim, disponibles sur Amazon.', 160))

{{-- Page filtrée par catégorie : non indexée, l'adresse de référence reste la page de la marque --}}
@if ($current)
    @section('robots', 'noindex, follow')
    @section('canonical', route('shop.brand', $brand))
@endif

{{-- Partage : logo de la marque --}}
@if ($brand->logo_url)
    @section('og_image', $brand->logo_url)
    @section('og_image_size', 'none')
    @section('og_image_alt', 'Logo ' . $brand->name)
@endif

@push('structured_data')
<script type="application/ld+json">{!! json_encode($brand->schema(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@if ($brand->faqSchema())
<script type="application/ld+json">{!! json_encode($brand->faqSchema(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endif
@endpush

@push('styles')
<link rel="stylesheet" href="{{ asset('css/boutique.css') . '?v=' . filemtime(public_path('css/boutique.css')) }}">
@endpush

@section('content')
<header class="shop-head">
    <div class="container-lg">
        <nav aria-label="Fil d'Ariane" class="mb-3">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="{{ route('shop.index') }}" class="text-white">Boutique</a></li>
                <li class="breadcrumb-item"><a href="{{ route('shop.brands') }}" class="text-white">Marques</a></li>
                <li class="breadcrumb-item active text-white-50" aria-current="page">{{ $brand->name }}</li>
            </ol>
        </nav>
        <div class="shop-brand-head">
            @if ($brand->logo_url)
                <div class="shop-brand-head__logo"><img src="{{ $brand->logo_url }}" alt="Logo {{ $brand->name }}"></div>
            @endif
            <div class="flex-fill" style="min-width: 240px;">
                <h1>{{ $brand->name }}</h1>
                @if ($brand->description)<p>{!! nl2br(e($brand->description)) !!}</p>@endif
                @if ($brand->website_url || $brand->amazon_url)
                    <div class="shop-brand-links">
                        @if ($brand->website_url)
                            <a href="{{ $brand->website_url }}" target="_blank" rel="noopener">Site officiel <span aria-hidden="true">↗</span></a>
                        @endif
                        @if ($brand->amazon_affiliate_url)
                            <a href="{{ $brand->amazon_affiliate_url }}" target="_blank" rel="noopener sponsored nofollow">Boutique {{ $brand->name }} sur Amazon <span aria-hidden="true">↗</span></a>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
</header>

<section class="py-5 bg-light">
    <div class="container-lg">
        @if ($products->isEmpty())
            <p class="text-muted">Aucun produit de cette marque pour le moment.</p>
        @else
            <h2 class="h4 fw-bold mb-3">Les produits {{ $brand->name }}@if ($current) : {{ $current->name }}@endif</h2>
            @if ($categories->count() > 1)
                <nav class="shop-subs mb-4" aria-label="Catégories de la boutique">
                    <a href="{{ route('shop.brand', $brand) }}" class="{{ $current ? '' : 'active' }}" @unless ($current) aria-current="page" @endunless>Tous <span class="shop-subs__count">{{ $categories->sum('products_count') }}</span></a>
                    @foreach ($categories as $category)
                        <a href="{{ route('shop.brand', ['brand' => $brand, 'categorie' => $category->slug]) }}" class="{{ $current?->id === $category->id ? 'active' : '' }}" @if ($current?->id === $category->id) aria-current="page" @endif>{{ $category->name }} <span class="shop-subs__count">{{ $category->products_count }}</span></a>
                    @endforeach
                </nav>
            @endif
            <div class="row g-4">
                @foreach ($products as $product)
                    <div class="col-sm-6 col-lg-4 col-xl-3">@include('public.shop.partials.card')</div>
                @endforeach
            </div>
            <div class="mt-4">{{ $products->links() }}</div>
        @endif

        {{-- Guide et FAQ de la marque --}}
        @if ($brand->guide || ! empty($brand->faq))
            <div class="row mt-5">
                <div class="col-lg-9">
                    @if ($brand->guide)
                        <section class="shop-guide mb-5" aria-labelledby="guide-titre">
                            <h2 id="guide-titre" class="h4 fw-bold mb-3">Bien choisir chez {{ $brand->name }}</h2>
                            <div>{!! nl2br(e($brand->guide)) !!}</div>
                        </section>
                    @endif
                    @if (! empty($brand->faq))
                        <section class="shop-faq" aria-labelledby="faq-titre">
                            <h2 id="faq-titre" class="h4 fw-bold mb-3">Questions fréquentes</h2>
                            @foreach ($brand->faq as $item)
                                <details class="shop-faq__item" @if ($loop->first) open @endif>
                                    <summary>{{ $item['q'] }}</summary>
                                    <div class="shop-faq__answer">{!! nl2br(e($item['a'])) !!}</div>
                                </details>
                            @endforeach
                        </section>
                    @endif
                </div>
            </div>
        @endif

        @include('public.shop.partials.disclosure')
    </div>
</section>
@endsection
