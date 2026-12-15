{{-- Marques « à la une » choisies dans l'admin : grands logos vers la page de chaque marque --}}
@if ($featuredBrands->isNotEmpty())
    <section class="shop-fbrands {{ $class ?? '' }}" aria-labelledby="fbrands-title">
        <h2 id="fbrands-title" class="h4 fw-bold mb-3">{{ $title ?? 'Marques à la une' }}</h2>
        <div class="shop-fbrands__grid">
            @foreach ($featuredBrands as $brand)
                <a href="{{ route('shop.brand', $brand) }}" class="shop-fbrands__item">
                    @if ($brand->logo_url)
                        <img src="{{ $brand->logo_url }}" alt="{{ $brand->name }}" loading="lazy">
                    @else
                        <span class="shop-fbrands__name">{{ $brand->name }}</span>
                    @endif
                </a>
            @endforeach
        </div>
    </section>
@endif
