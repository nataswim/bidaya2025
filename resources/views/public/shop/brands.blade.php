@extends('layouts.public')

@section('title', 'Toutes les marques – Boutique Nataswim')
@section('meta_description', 'Les marques de matériel de natation, de triathlon et de plongée sélectionnées par Nataswim : Arena, Speedo et bien d\'autres.')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/boutique.css') . '?v=' . filemtime(public_path('css/boutique.css')) }}">
@endpush

@section('content')
<header class="shop-head">
    <div class="container-lg">
        <nav aria-label="Fil d'Ariane" class="mb-2">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="{{ route('shop.index') }}" class="text-white">Boutique</a></li>
                <li class="breadcrumb-item active text-white-50" aria-current="page">Marques</li>
            </ol>
        </nav>
        <h1>Toutes les marques</h1>
        <p>Les marques dont nous avons sélectionné des produits.</p>
    </div>
</header>

<section class="py-5 bg-light">
    <div class="container-lg">
        @if ($brands->isEmpty())
            <p class="text-muted">Aucune marque pour le moment.</p>
        @else
            @include('public.shop.partials.featured-brands', ['class' => 'mb-5'])
            @if ($featuredBrands->isNotEmpty())<h2 class="h4 fw-bold mb-3">Toutes les marques</h2>@endif
            <div class="shop-brands">
                @foreach ($brands as $brand)
                    <article class="shop-brand-tile">
                        <div class="shop-brand-tile__logo">
                            @if ($brand->logo_url)
                                <img src="{{ $brand->logo_url }}" alt="" loading="lazy">
                            @else
                                <span class="shop-brand-tile__initial" aria-hidden="true">{{ mb_strtoupper(mb_substr($brand->name, 0, 1)) }}</span>
                            @endif
                        </div>
                        <a href="{{ route('shop.brand', $brand) }}">{{ $brand->name }}</a>
                        <small class="text-muted">{{ $brand->products_count }} produit{{ $brand->products_count > 1 ? 's' : '' }}</small>
                    </article>
                @endforeach
            </div>
        @endif

        @include('public.shop.partials.disclosure')
    </div>
</section>
@endsection
