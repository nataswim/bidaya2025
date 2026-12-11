{{-- Carte produit de la boutique : image, marque, titre (vers la fiche), boutons vers Amazon (aucun prix affiché) --}}
<article class="shop-card">
    <a href="{{ route('shop.show', $product) }}" class="shop-card__img" tabindex="-1" aria-hidden="true">
        @if ($product->image)
            <img src="{{ $product->image }}" alt="" loading="lazy" referrerpolicy="no-referrer">
        @endif
    </a>
    <div class="shop-card__body">
        @if ($product->brand)
            <div class="shop-card__brand">
                @if ($product->brand_url)<a href="{{ $product->brand_url }}">{{ $product->brand }}</a>@else{{ $product->brand }}@endif
            </div>
        @endif
        <h3 class="shop-card__title"><a href="{{ route('shop.show', $product) }}">{{ $product->title }}</a></h3>
        @include('public.shop.partials.buttons')
    </div>
</article>
