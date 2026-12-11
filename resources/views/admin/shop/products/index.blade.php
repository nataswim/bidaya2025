@extends('layouts.admin')

@section('title', 'Boutique – Produits')
@section('page-title', 'Boutique')
@section('page-description', 'Produits Amazon en affiliation : import, modification, publication et clics')

@section('content')
@include('admin.shop._tabs')

<div class="row g-3 mb-3">
    <div class="col-sm-4"><div class="card border-0 shadow-sm"><div class="card-body py-2"><small class="text-muted">Publiés</small><div class="h4 mb-0">{{ $publishedCount }}</div></div></div></div>
    <div class="col-sm-4"><div class="card border-0 shadow-sm"><div class="card-body py-2"><small class="text-muted">Brouillons</small><div class="h4 mb-0">{{ $draftCount }}</div></div></div></div>
    <div class="col-sm-4"><div class="card border-0 shadow-sm"><div class="card-body py-2"><small class="text-muted">Clics vers Amazon</small><div class="h4 mb-0">{{ number_format($totalClicks, 0, ',', ' ') }}</div></div></div></div>
</div>

{{-- Import rapide par lien --}}
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('admin.shop-products.create') }}" class="row g-2 align-items-center">
            <div class="col-md">
                <label for="source" class="visually-hidden">Lien ou code produit Amazon</label>
                <input type="text" id="source" name="source" class="form-control" placeholder="Collez un lien amazon.fr (ou amzn.to / amzn.eu) ou un code produit, ex. B0B8YRG733" required>
            </div>
            <div class="col-md-auto d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="fas fa-download me-1" aria-hidden="true"></i>Importer depuis Amazon</button>
                <a href="{{ route('admin.shop-products.search') }}" class="btn btn-outline-primary"><i class="fas fa-magnifying-glass me-1" aria-hidden="true"></i>Rechercher</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white p-3">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-3">
                <input type="search" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="Titre, marque, code produit…" aria-label="Rechercher">
            </div>
            <div class="col-md-3">
                <select name="category" class="form-select form-select-sm" aria-label="Catégorie">
                    <option value="">Toutes les catégories</option>
                    @foreach ($categories as $c)
                        <option value="{{ $c->id }}" @selected($categoryId === $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select form-select-sm" aria-label="État">
                    <option value="">Tous les états</option>
                    <option value="published" @selected($status === 'published')>Publiés</option>
                    <option value="draft" @selected($status === 'draft')>Brouillons</option>
                    <option value="none" @selected($status === 'none')>Sans catégorie</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="sort" class="form-select form-select-sm" aria-label="Tri">
                    <option value="recent" @selected($sort === 'recent')>Les plus récents</option>
                    <option value="clicks" @selected($sort === 'clicks')>Les plus cliqués</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-outline-primary">Filtrer</button>
            </div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr><th style="width:64px">Image</th><th>Produit</th><th>Catégorie</th><th>État</th><th class="text-center">Clics</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
                @forelse ($products as $product)
                    <tr>
                        <td>
                            @if ($product->image)
                                <img src="{{ $product->image }}" alt="" width="56" height="56" class="rounded border bg-white" style="object-fit: contain;" loading="lazy" referrerpolicy="no-referrer">
                            @endif
                        </td>
                        <td>
                            <strong>{{ $product->title }}</strong>
                            <div class="small text-muted">{{ $product->brand ? $product->brand . ' · ' : '' }}<code>{{ $product->asin }}</code></div>
                        </td>
                        <td class="small">
                            @if ($product->category)
                                {{ $product->category->name }}@if ($product->subcategory) › {{ $product->subcategory->name }}@endif
                            @else
                                <span class="badge text-bg-warning">Sans catégorie</span>
                            @endif
                        </td>
                        <td>
                            {!! $product->isPublished() ? '<span class="badge text-bg-success">Publié</span>' : '<span class="badge text-bg-secondary">Brouillon</span>' !!}
                            @if ($product->is_featured)<span class="badge text-bg-warning">À la une</span>@endif
                        </td>
                        <td class="text-center">{{ $product->clicks }}</td>
                        <td class="text-end text-nowrap">
                            @if ($product->isPublished() && $product->category)
                                <a href="{{ route('shop.show', $product) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm">Voir</a>
                            @endif
                            <a href="{{ route('admin.shop-products.edit', $product) }}" class="btn btn-outline-primary btn-sm">Modifier</a>
                            <form method="POST" action="{{ route('admin.shop-products.destroy', $product) }}" class="d-inline" onsubmit="return confirm('Supprimer ce produit de la boutique ?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Aucun produit. Importez-en un avec un lien Amazon, ou utilisez « Rechercher sur Amazon ».</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($products->hasPages())
        <div class="card-footer bg-white">{{ $products->links() }}</div>
    @endif
</div>

{{-- Vérification des identifiants de la Creators API --}}
<form method="POST" action="{{ route('admin.shop-products.test') }}" class="mt-3 text-end">
    @csrf
    <button type="submit" class="btn btn-link btn-sm"><i class="fas fa-plug me-1" aria-hidden="true"></i>Tester la connexion Amazon</button>
</form>
@endsection
