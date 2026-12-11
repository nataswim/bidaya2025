@extends('layouts.public')

@php $pageName = $subcategory ? $subcategory->name . ' – ' . $category->name : $category->name; @endphp
@section('title', $pageName . ' – Boutique Nataswim')
@section('meta_description', \Illuminate\Support\Str::limit(($subcategory?->description ?: $category->description) ?: 'Sélection Nataswim : ' . $pageName . ', disponible sur Amazon.', 160))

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

        @include('public.shop.partials.disclosure')
    </div>
</section>
@endsection
