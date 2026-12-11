@extends('layouts.admin')

@section('title', $brand->exists ? 'Boutique – Modifier la marque' : 'Boutique – Nouvelle marque')
@section('page-title', $brand->exists ? 'Marque : ' . $brand->name : 'Nouvelle marque')
@section('page-description', 'Boutique')

@section('content')
@include('admin.shop._tabs')

<form method="POST" action="{{ $brand->exists ? route('admin.shop-brands.update', $brand) : route('admin.shop-brands.store') }}" enctype="multipart/form-data">
    @csrf
    @if ($brand->exists) @method('PUT') @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <div class="mb-3">
                        <label for="name" class="form-label fw-semibold">Nom *</label>
                        <input type="text" id="name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $brand->name) }}" maxlength="120" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="slug" class="form-label fw-semibold">Adresse (slug)</label>
                        <div class="input-group">
                            <span class="input-group-text">/boutique/marque/</span>
                            <input type="text" id="slug" name="slug" class="form-control @error('slug') is-invalid @enderror" value="{{ old('slug', $brand->slug) }}" maxlength="140" placeholder="créée à partir du nom">
                            @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label fw-semibold">Description</label>
                        <textarea id="description" name="description" rows="5" class="form-control @error('description') is-invalid @enderror" placeholder="Histoire de la marque, sa spécialité, pourquoi nous la recommandons…">{{ old('description', $brand->description) }}</textarea>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="website_url" class="form-label fw-semibold">Site officiel</label>
                            <input type="url" id="website_url" name="website_url" class="form-control @error('website_url') is-invalid @enderror" value="{{ old('website_url', $brand->website_url) }}" maxlength="500" placeholder="https://www.arenasport.com">
                            @error('website_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="amazon_url" class="form-label fw-semibold">Boutique de la marque sur Amazon</label>
                            <input type="url" id="amazon_url" name="amazon_url" class="form-control @error('amazon_url') is-invalid @enderror" value="{{ old('amazon_url', $brand->amazon_url) }}" maxlength="500" placeholder="https://www.amazon.fr/stores/…">
                            <div class="form-text">Le tag nataswim-21 est ajouté automatiquement.</div>
                            @error('amazon_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    {{-- Guide et FAQ de la marque --}}
                    <div class="mb-3">
                        <label for="guide" class="form-label fw-semibold">Guide de la marque</label>
                        <textarea id="guide" name="guide" rows="8" class="form-control @error('guide') is-invalid @enderror" placeholder="Gammes, tailles, conseils pour choisir parmi ses produits… (les retours à la ligne sont conservés)">{{ old('guide', $brand->guide) }}</textarea>
                        <div class="form-text">Affiché sous les produits de la marque.</div>
                        @error('guide')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    @include('admin.shop.partials.faq-fields', ['faqItems' => $brand->faq])
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" @checked(old('is_active', $brand->is_active))>
                        <label class="form-check-label fw-semibold" for="is_active">Active (page visible)</label>
                    </div>
                    <div class="mb-4">
                        <label for="sort_order" class="form-label fw-semibold">Ordre</label>
                        <input type="number" id="sort_order" name="sort_order" min="0" class="form-control" value="{{ old('sort_order', $brand->sort_order ?? 0) }}">
                    </div>
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1" aria-hidden="true"></i>Enregistrer</button>
                        <a href="{{ route('admin.shop-brands.index') }}" class="btn btn-outline-secondary">Retour à la liste</a>
                    </div>
                    @if ($brand->exists)
                        <p class="small text-muted mt-3 mb-0">{{ $brand->products_count }} produit(s) relié(s).</p>
                    @endif
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h2 class="h6 fw-semibold">Logo</h2>
                    @if ($brand->logo_url)
                        <img src="{{ $brand->logo_url }}" alt="Logo {{ $brand->name }}" class="img-fluid border rounded bg-white p-2 mb-2 d-block mx-auto" style="max-height: 120px; object-fit: contain;">
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="remove_logo" value="1" id="remove_logo">
                            <label class="form-check-label small" for="remove_logo">Supprimer le logo</label>
                        </div>
                    @endif
                    <label for="logo" class="form-label small fw-semibold">{{ $brand->logo_url ? 'Remplacer le logo' : 'Envoyer le logo' }} (PNG, JPG ou WebP, 1 Mo)</label>
                    <input type="file" id="logo" name="logo" accept="image/png,image/jpeg,image/webp" class="form-control form-control-sm @error('logo') is-invalid @enderror">
                    <div class="form-text">Idéalement un PNG à fond transparent, format horizontal. À prendre dans l'espace presse de la marque.</div>
                    @error('logo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
