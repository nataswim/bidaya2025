@extends('layouts.public')

@section('title', 'Boutique – matériel de natation et d\'entraînement sélectionné par Nataswim')
@section('meta_description', 'La boutique Nataswim : matériel de natation, d\'entraînement et de récupération sélectionné par nos coachs, disponible sur Amazon.')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/boutique.css') . '?v=' . filemtime(public_path('css/boutique.css')) }}">
@endpush

@section('content')
<header class="shop-head text-center">
    <div class="container-lg">
        <h1>Boutique</h1>
        <p>Le matériel que nous recommandons pour nager, s'entraîner et récupérer.</p>
        <a href="{{ route('shop.brands') }}" class="shop-head__link">Toutes les marques →</a>
    </div>
</header>

<section class="py-5 bg-light">
    <div class="container-lg">
        @if ($categories->isEmpty())
            <p class="text-muted text-center">La boutique est en cours de préparation.</p>
        @else
            <div class="row g-4">
                @foreach ($categories as $category)
                    <div class="col-md-6 col-lg-4">
                        <article class="shop-cat">
                            <div class="shop-cat__body">
                                <h2 class="shop-cat__title"><a href="{{ route('shop.category', $category) }}">{{ $category->name }}</a></h2>
                                @if ($category->description)<p class="shop-cat__desc">{{ $category->description }}</p>@endif
                                @php $subs = $category->subcategories->where('products_count', '>', 0); @endphp
                                @if ($subs->isNotEmpty())
                                    <ul class="shop-cat__subs">
                                        @foreach ($subs as $sub)
                                            <li><span>{{ $sub->name }}</span><span class="text-muted">{{ $sub->products_count }}</span></li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                            <div class="shop-cat__foot">{{ $category->products_count }} produit{{ $category->products_count > 1 ? 's' : '' }} →</div>
                        </article>
                    </div>
                @endforeach
            </div>
        @endif

        @include('public.shop.partials.featured-brands', ['title' => 'Nos marques à la une', 'class' => 'mt-5'])

        <p class="text-center mt-4 mb-0"><a href="{{ route('shop.brands') }}" class="fw-semibold">Voir toutes les marques →</a></p>

        @include('public.shop.partials.disclosure')
    </div>
</section>
@endsection
