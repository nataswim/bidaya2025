@extends('layouts.public')

@section('title', $product->title . ' – Boutique Nataswim')
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags($product->description ?: implode(' ', (array) $product->features)) ?: $product->title, 160))

{{-- Partage sur les réseaux sociaux : image du produit (photo personnelle ou image Amazon) --}}
@if ($product->image_absolute)
    @section('og_image', $product->image_absolute)
    @section('og_image_size', 'none')
    @section('og_image_alt', $product->title)
@endif
@section('og_type', 'product')

{{-- Données structurées : produit + avis Nataswim --}}
@push('structured_data')
<script type="application/ld+json">{!! json_encode($product->schema(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@push('styles')
<link rel="stylesheet" href="{{ asset('css/boutique.css') . '?v=' . filemtime(public_path('css/boutique.css')) }}">
@endpush

@section('content')
<section class="py-4 py-lg-5 bg-light">
    <div class="container-lg">
        <nav aria-label="Fil d'Ariane" class="mb-4">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="{{ route('shop.index') }}">Boutique</a></li>
                <li class="breadcrumb-item"><a href="{{ route('shop.category', $product->category) }}">{{ $product->category->name }}</a></li>
                @if ($product->subcategory)
                    <li class="breadcrumb-item"><a href="{{ route('shop.subcategory', [$product->category, $product->subcategory]) }}">{{ $product->subcategory->name }}</a></li>
                @endif
                <li class="breadcrumb-item active" aria-current="page">{{ \Illuminate\Support\Str::limit($product->title, 60) }}</li>
            </ol>
        </nav>

        <div class="row g-4 g-lg-5">
            <div class="col-md-5">
                <div class="shop-product__img">
                    @if ($product->image)
                        <img src="{{ $product->image }}" alt="{{ $product->title }}" referrerpolicy="no-referrer">
                    @endif
                </div>
            </div>
            <div class="col-md-7">
                @if ($product->brand)
                    <div class="shop-card__brand mb-1">
                        @if ($product->brand_url)<a href="{{ $product->brand_url }}" title="Tous les produits {{ $product->brand }}">{{ $product->brand }}</a>@else{{ $product->brand }}@endif
                    </div>
                @endif
                <h1 class="h2 fw-bold mb-3">{{ $product->title }}</h1>

                <div class="mb-4" style="max-width: 420px;">@include('public.shop.partials.buttons')</div>

                @if ($product->description)
                    <div class="mb-4">{!! nl2br(e($product->description)) !!}</div>
                @endif

                {{-- Avis Nataswim --}}
                @if ($product->rating || ! empty($product->pros) || ! empty($product->cons))
                    <section class="shop-review mb-4" aria-labelledby="avis-titre">
                        <h2 id="avis-titre" class="h5 fw-bold mb-2">Avis Nataswim</h2>
                        @if ($product->rating)
                            <p class="shop-stars mb-3">
                                <span aria-hidden="true">{{ str_repeat('★', $product->rating) }}<span class="shop-stars__off">{{ str_repeat('★', 5 - $product->rating) }}</span></span>
                                <span class="ms-1 fw-semibold">{{ $product->rating }}/5</span>
                                <span class="visually-hidden">Note : {{ $product->rating }} sur 5</span>
                            </p>
                        @endif
                        <div class="row g-3">
                            @if (! empty($product->pros))
                                <div class="col-sm-6">
                                    <h3 class="h6 fw-bold text-success mb-2">Points forts</h3>
                                    <ul class="shop-notes shop-notes--pros">
                                        @foreach ($product->pros as $pro)<li>{{ $pro }}</li>@endforeach
                                    </ul>
                                </div>
                            @endif
                            @if (! empty($product->cons))
                                <div class="col-sm-6">
                                    <h3 class="h6 fw-bold text-danger mb-2">Points faibles</h3>
                                    <ul class="shop-notes shop-notes--cons">
                                        @foreach ($product->cons as $con)<li>{{ $con }}</li>@endforeach
                                    </ul>
                                </div>
                            @endif
                        </div>
                    </section>
                @endif

                @if (! empty($product->features))
                    <h2 class="h5 fw-bold">Points clés</h2>
                    <ul class="shop-product__features mb-4">
                        @foreach ($product->features as $feature)
                            <li>{{ $feature }}</li>
                        @endforeach
                    </ul>
                @endif

                <div style="max-width: 420px;">@include('public.shop.partials.buttons')</div>
                @include('public.shop.partials.disclosure')
            </div>
        </div>

        {{-- Bandeau « À la une » --}}
        @if ($featured->isNotEmpty())
            <section class="shop-featured mt-5" aria-labelledby="une-titre">
                <h2 id="une-titre" class="h4 fw-bold mb-3">À la une</h2>
                <div class="shop-featured__track">
                    @foreach ($featured as $item)
                        <div class="shop-featured__item">@include('public.shop.partials.card', ['product' => $item])</div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</section>
@endsection
