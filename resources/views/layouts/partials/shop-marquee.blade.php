{{-- Bandeau défilant des produits « À la une » de la boutique, au-dessus du pied de page (styles dans public/css/footer.css) --}}
@php($marquee = \App\Models\ShopProduct::marquee())
@if ($marquee->isNotEmpty())
    <section class="sm" aria-labelledby="sm-title">
        <div class="container-lg sm__head">
            <h2 id="sm-title" class="sm__title">Le matériel à la une</h2>
            <a href="{{ route('shop.index') }}" class="sm__all">Voir la boutique →</a>
        </div>
        <div class="sm__viewport">
            {{-- Liste répétée deux fois pour une boucle sans saut ; la copie est cachée aux lecteurs d'écran et au clavier --}}
            <div class="sm__track" style="--sm-duration: {{ max(20, $marquee->count() * 5) }}s;">
                @foreach ([false, true] as $copy)
                    <ul class="sm__list" @if ($copy) aria-hidden="true" @endif>
                        @foreach ($marquee as $item)
                            <li>
                                <a href="{{ $item['url'] }}" class="sm__item" @if ($copy) tabindex="-1" @endif>
                                    <span class="sm__img"><img src="{{ $item['image'] }}" alt="" loading="lazy" referrerpolicy="no-referrer"></span>
                                    <span class="sm__name">{{ $item['title'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            </div>
        </div>
    </section>
@endif
