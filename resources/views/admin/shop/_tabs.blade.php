{{-- Onglets de la boutique (admin) --}}
<ul class="nav nav-tabs mb-4">
    <li class="nav-item"><a class="nav-link {{ request()->routeIs('admin.shop-products.index', 'admin.shop-products.create', 'admin.shop-products.edit') ? 'active' : '' }}" href="{{ route('admin.shop-products.index') }}">Produits</a></li>
    <li class="nav-item"><a class="nav-link {{ request()->routeIs('admin.shop-products.search') ? 'active' : '' }}" href="{{ route('admin.shop-products.search') }}">Rechercher sur Amazon</a></li>
    <li class="nav-item"><a class="nav-link {{ request()->routeIs('admin.shop-brands.*') ? 'active' : '' }}" href="{{ route('admin.shop-brands.index') }}">Marques</a></li>
    <li class="nav-item"><a class="nav-link {{ request()->routeIs('admin.shop-categories.*') ? 'active' : '' }}" href="{{ route('admin.shop-categories.index') }}">Catégories</a></li>
    <li class="nav-item"><a class="nav-link {{ request()->routeIs('admin.shop-subcategories.*') ? 'active' : '' }}" href="{{ route('admin.shop-subcategories.index') }}">Sous-catégories</a></li>
    <li class="nav-item ms-auto"><a class="nav-link" href="{{ route('shop.index') }}" target="_blank" rel="noopener">Voir la boutique <i class="fas fa-up-right-from-square small" aria-hidden="true"></i></a></li>
</ul>
