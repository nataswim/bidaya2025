{{-- Boutons vers Amazon (lien d'affiliation, compteur de clics) --}}
<div class="shop-actions">
    <a href="{{ route('shop.go', $product->id) }}" class="shop-btn shop-btn--price" target="_blank" rel="noopener sponsored nofollow">Voir le prix</a>
    <a href="{{ route('shop.go', $product->id) }}" class="shop-btn shop-btn--details" target="_blank" rel="noopener sponsored nofollow">Détails</a>
</div>
