@extends('layouts.public')

@php $pageName = $subcategory ? $subcategory->name . ' – ' . $category->name : $category->name; @endphp
@section('title', $pageName . ' – Boutique Nataswim')
@section('meta_description', \Illuminate\Support\Str::limit(($subcategory?->description ?: $category->description) ?: 'Sélection Nataswim : ' . $pageName . ', disponible sur Amazon.', 160))

{{-- FAQ de la catégorie en données structurées --}}
@if (! $subcategory && $category->faqSchema())
    @push('structured_data')
    <script type="application/ld+json">{!! json_encode($category->faqSchema(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @endpush
@endif

@push('styles')
<link rel="stylesheet" href="{{ asset('css/boutique.css') . '?v=' . filemtime(public_path('css/boutique.css')) }}">
@endpush

@section('content')
<header class="shop-head">
    <div class="container-lg">
        <nav aria-label="Fil d'Ariane" class="mb-2">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="{{ route('shop.index') }}" class="text-white">Boutique</a></li>
                @if ($subcategory)
                    <li class="breadcrumb-item"><a href="{{ route('shop.category', $category) }}" class="text-white">{{ $category->name }}</a></li>
                    <li class="breadcrumb-item active text-white-50" aria-current="page">{{ $subcategory->name }}</li>
                @else
                    <li class="breadcrumb-item active text-white-50" aria-current="page">{{ $category->name }}</li>
                @endif
            </ol>
        </nav>
        <h1>{{ $subcategory?->name ?? $category->name }}</h1>
        @if ($subcategory?->description ?? $category->description)<p>{{ $subcategory?->description ?? $category->description }}</p>@endif
    </div>
</header>

<section class="py-5 bg-light">
    <div class="container-lg">
        @if ($subcategories->isNotEmpty())
            <nav class="shop-subs mb-4" aria-label="Sous-catégories">
                <a href="{{ route('shop.category', $category) }}" class="{{ $subcategory ? '' : 'active' }}" @if (! $subcategory) aria-current="page" @endif>Tout</a>
                @foreach ($subcategories as $sub)
                    <a href="{{ route('shop.subcategory', [$category, $sub]) }}" class="{{ $subcategory?->id === $sub->id ? 'active' : '' }}" @if ($subcategory?->id === $sub->id) aria-current="page" @endif>{{ $sub->name }}</a>
                @endforeach
            </nav>
        @endif

        @if ($products->isEmpty())
            <p class="text-muted">Aucun produit pour le moment dans cette rubrique.</p>
        @else
            <div class="row g-4">
                @foreach ($products as $product)
                    <div class="col-sm-6 col-lg-4 col-xl-3">@include('public.shop.partials.card')</div>
                @endforeach
            </div>
            <div class="mt-4">{{ $products->links() }}</div>
        @endif

        {{-- Guide d'achat et FAQ de la catégorie --}}
        @if (! $subcategory && ($category->guide || ! empty($category->faq)))
            <div class="row mt-5">
                <div class="col-lg-9">
                    @if ($category->guide)
                        <section class="shop-guide mb-5" aria-labelledby="guide-titre">
                            <h2 id="guide-titre" class="h4 fw-bold mb-3">Guide d'achat : {{ \Illuminate\Support\Str::lower($category->name) }}</h2>
                            <div>{!! nl2br(e($category->guide)) !!}</div>
                        </section>
                    @endif
                    @if (! empty($category->faq))
                        <section class="shop-faq" aria-labelledby="faq-titre">
                            <h2 id="faq-titre" class="h4 fw-bold mb-3">Questions fréquentes</h2>
                            @foreach ($category->faq as $item)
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
