@extends('layouts.public')

@section('title', $product->title . ' – Boutique Nataswim')
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags($product->description ?: implode(' ', (array) $product->features)) ?: $product->title, 160))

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
                @if ($product->brand)<div class="shop-card__brand mb-1">{{ $product->brand }}</div>@endif
                <h1 class="h2 fw-bold mb-3">{{ $product->title }}</h1>

                <div class="mb-4" style="max-width: 420px;">@include('public.shop.partials.buttons')</div>

                @if ($product->description)
                    <div class="mb-4">{!! nl2br(e($product->description)) !!}</div>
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
    </div>
</section>
@endsection
