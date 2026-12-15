@extends('layouts.admin')

@section('title', 'Boutique – Marques')
@section('page-title', 'Boutique')
@section('page-description', 'Marques : logo, description, liens, guide et FAQ de chaque marque')

@section('content')
@include('admin.shop._tabs')

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white p-3 d-flex flex-wrap gap-2 align-items-center">
        <form method="GET" class="d-flex gap-2">
            <input type="search" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="Rechercher une marque" aria-label="Rechercher une marque">
            <button type="submit" class="btn btn-sm btn-outline-primary">Filtrer</button>
        </form>
        <a href="{{ route('admin.shop-brands.create') }}" class="btn btn-sm btn-primary ms-auto"><i class="fas fa-plus me-1" aria-hidden="true"></i>Nouvelle marque</a>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr><th style="width:80px">Logo</th><th>Marque</th><th class="text-center">Produits</th><th>Fiche</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
                @forelse ($brands as $brand)
                    <tr>
                        <td>
                            @if ($brand->logo_url)
                                <img src="{{ $brand->logo_url }}" alt="" width="64" height="40" class="border rounded bg-white p-1" style="object-fit: contain;">
                            @else
                                <span class="badge text-bg-light border">Sans logo</span>
                            @endif
                        </td>
                        <td>
                            <strong>{{ $brand->name }}</strong>
                            @unless ($brand->is_active)<span class="badge text-bg-secondary ms-1">Inactive</span>@endunless
                            @if ($brand->is_featured)<span class="badge text-bg-warning ms-1">À la une</span>@endif
                            <div class="small text-muted">/boutique/marque/{{ $brand->slug }}</div>
                        </td>
                        <td class="text-center">{{ $brand->published_count }} <span class="text-muted small">/ {{ $brand->products_count }}</span></td>
                        <td class="small">
                            {!! $brand->description ? '<span class="text-success">✓ description</span>' : '<span class="text-muted">— description</span>' !!}<br>
                            {!! ($brand->website_url || $brand->amazon_url) ? '<span class="text-success">✓ liens</span>' : '<span class="text-muted">— liens</span>' !!}
                        </td>
                        <td class="text-end text-nowrap">
                            @if ($brand->is_active && $brand->published_count)
                                <a href="{{ route('shop.brand', $brand) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm">Voir</a>
                            @endif
                            <a href="{{ route('admin.shop-brands.edit', $brand) }}" class="btn btn-outline-primary btn-sm">Modifier</a>
                            <form method="POST" action="{{ route('admin.shop-brands.destroy', $brand) }}" class="d-inline" onsubmit="return confirm('Supprimer cette marque ? Ses produits garderont le nom de la marque, sans page.');">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">Aucune marque. Elles sont créées automatiquement à l'import des produits Amazon.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($brands->hasPages())
        <div class="card-footer bg-white">{{ $brands->links() }}</div>
    @endif
</div>
<p class="small text-muted mt-2">Produits : publiés / total. Une marque sans produit publié n'apparaît pas sur le site.</p>
@endsection
