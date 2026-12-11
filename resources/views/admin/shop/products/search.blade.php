@extends('layouts.admin')

@section('title', 'Boutique – Rechercher sur Amazon')
@section('page-title', 'Rechercher sur Amazon')
@section('page-description', 'Tapez un ou plusieurs mots-clés, cochez les produits à ajouter à la boutique')

@section('content')
@include('admin.shop._tabs')

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('admin.shop-products.search') }}" class="row g-2 align-items-center">
            <div class="col-md">
                <label for="q" class="visually-hidden">Mots-clés</label>
                <input type="search" id="q" name="q" value="{{ $keywords }}" class="form-control" placeholder="Ex. plaquettes natation, lunettes piscine, pull buoy…" minlength="2" required autofocus>
            </div>
            <div class="col-md-auto">
                <button type="submit" class="btn btn-primary"><i class="fas fa-magnifying-glass me-1" aria-hidden="true"></i>Rechercher sur amazon.fr</button>
            </div>
        </form>
        @unless ($configured)
            <p class="small text-danger mb-0 mt-2">Connexion Amazon non configurée : ajoutez AMAZON_CREATORS_CREDENTIAL_ID et AMAZON_CREATORS_CREDENTIAL_SECRET dans le fichier .env.</p>
        @endunless
    </div>
</div>

@if ($error)
    <div class="alert alert-danger">{{ $error }}</div>
@endif

@if ($keywords !== '' && ! $error)
    @if (empty($results['items']))
        <p class="text-muted">Aucun produit trouvé pour « {{ $keywords }} ».</p>
    @else
        <form method="POST" action="{{ route('admin.shop-products.import') }}" id="importForm">
            @csrf
            {{-- Rangement des produits ajoutés --}}
            <div class="card border-0 shadow-sm mb-3 position-sticky" style="top: .5rem; z-index: 5;">
                <div class="card-body p-3 d-flex flex-wrap gap-2 align-items-center">
                    <strong class="me-2"><span id="selCount">0</span> sélectionné(s)</strong>
                    <label for="shop_category_id" class="visually-hidden">Catégorie</label>
                    <select id="shop_category_id" name="shop_category_id" class="form-select form-select-sm" style="max-width: 220px;">
                        <option value="">Catégorie : à choisir plus tard</option>
                        @foreach ($categories as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                    <label for="shop_subcategory_id" class="visually-hidden">Sous-catégorie</label>
                    <select id="shop_subcategory_id" name="shop_subcategory_id" class="form-select form-select-sm" style="max-width: 220px;">
                        <option value="">Sous-catégorie : aucune</option>
                        @foreach ($categories as $c)
                            @foreach ($c->subcategories as $sub)
                                <option value="{{ $sub->id }}" data-category="{{ $c->id }}">{{ $sub->name }}</option>
                            @endforeach
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-success btn-sm ms-auto" id="importBtn" disabled>
                        <i class="fas fa-plus me-1" aria-hidden="true"></i>Ajouter la sélection (en brouillon)
                    </button>
                </div>
            </div>
            @error('asins')<div class="alert alert-danger py-2">{{ $message }}</div>@enderror

            <p class="small text-muted">
                {{ number_format($results['total'], 0, ',', ' ') }} résultat(s) sur Amazon · page {{ $page }}.
                Les produits ajoutés sont enregistrés en brouillon : adaptez le titre et la description avant de les publier.
            </p>

            <div class="row g-3">
                @foreach ($results['items'] as $item)
                    @php $inShop = $existing->get($item['asin']); @endphp
                    <div class="col-sm-6 col-lg-4 col-xxl-3">
                        <label class="card h-100 border shadow-sm {{ $inShop ? 'opacity-75' : '' }}" style="cursor: {{ $inShop ? 'default' : 'pointer' }};">
                            <div class="p-3 text-center bg-white" style="height: 170px;">
                                @if ($item['image'])
                                    <img src="{{ $item['image'] }}" alt="" class="h-100 w-100" style="object-fit: contain;" loading="lazy" referrerpolicy="no-referrer">
                                @endif
                            </div>
                            <div class="card-body p-3 d-flex flex-column">
                                <div class="small text-muted mb-1">{{ $item['brand'] }} <code class="ms-1">{{ $item['asin'] }}</code></div>
                                <div class="small fw-semibold mb-2" style="display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;">{{ $item['title'] }}</div>
                                <div class="mt-auto d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    @if ($inShop)
                                        <a href="{{ route('admin.shop-products.edit', $inShop->slug) }}" class="badge text-bg-success text-decoration-none">Déjà dans la boutique · modifier</a>
                                    @else
                                        <span class="form-check mb-0">
                                            <input class="form-check-input" type="checkbox" name="asins[]" value="{{ $item['asin'] }}" data-select>
                                            <span class="form-check-label small">Ajouter</span>
                                        </span>
                                    @endif
                                    <a href="{{ \App\Support\AmazonLink::affiliateUrl($item['asin']) }}" target="_blank" rel="noopener sponsored nofollow" class="small">Voir sur Amazon</a>
                                </div>
                            </div>
                        </label>
                    </div>
                @endforeach
            </div>
        </form>

        {{-- Pages (Amazon renvoie 10 pages au plus) --}}
        @php $lastPage = min(10, (int) ceil($results['total'] / 10)); @endphp
        @if ($lastPage > 1)
            <nav aria-label="Pages de résultats" class="mt-4 d-flex justify-content-center gap-2">
                @if ($page > 1)
                    <a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.shop-products.search', ['q' => $keywords, 'page' => $page - 1]) }}">← Page précédente</a>
                @endif
                <span class="btn btn-sm disabled">Page {{ $page }} / {{ $lastPage }}</span>
                @if ($page < $lastPage)
                    <a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.shop-products.search', ['q' => $keywords, 'page' => $page + 1]) }}">Page suivante →</a>
                @endif
            </nav>
        @endif
    @endif
@endif
@endsection

@push('scripts')
<script>
// Sélection (10 produits au plus par ajout) et sous-catégories de la catégorie choisie
document.addEventListener('DOMContentLoaded', function () {
    const boxes = document.querySelectorAll('[data-select]');
    const count = document.getElementById('selCount');
    const btn = document.getElementById('importBtn');
    const update = () => {
        const n = [...boxes].filter(b => b.checked).length;
        if (count) count.textContent = n;
        if (btn) btn.disabled = n === 0;
    };
    boxes.forEach(b => b.addEventListener('change', update));
    update();

    const cat = document.getElementById('shop_category_id');
    const sub = document.getElementById('shop_subcategory_id');
    if (cat && sub) {
        const filter = () => sub.querySelectorAll('option[data-category]').forEach(o => {
            o.hidden = o.dataset.category !== cat.value;
            if (o.hidden && o.selected) sub.value = '';
        });
        cat.addEventListener('change', filter);
        filter();
    }
});
</script>
@endpush
