@extends('layouts.admin')

@section('title', $brand->exists ? 'Boutique – Modifier la marque' : 'Boutique – Nouvelle marque')
@section('page-title', $brand->exists ? 'Marque : ' . $brand->name : 'Nouvelle marque')
@section('page-description', 'Boutique')

@section('content')
@include('admin.shop._tabs')

<form method="POST" action="{{ $brand->exists ? route('admin.shop-brands.update', $brand) : route('admin.shop-brands.store') }}" enctype="multipart/form-data"
      data-ai-url="{{ route('admin.shop-brands.optimize') }}" data-ai-key="brand_id" data-ai-id="{{ $brand->id }}">
    @csrf
    @if ($brand->exists) @method('PUT') @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    @unless ($aiConfigured)
                        <p class="small text-muted mb-3"><i class="fas fa-circle-info me-1" aria-hidden="true"></i>Boutons « Optimiser avec l'IA » : ajoutez <code>ANTHROPIC_API_KEY</code> dans le .env pour les activer.</p>
                    @endunless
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
                        <div class="d-flex justify-content-between align-items-end gap-2">
                            <label for="description" class="form-label fw-semibold">Description</label>
                            @include('admin.shop.partials.ai-button', ['field' => 'description'])
                        </div>
                        <textarea id="description" name="description" rows="5" class="form-control @error('description') is-invalid @enderror" placeholder="Histoire de la marque, sa spécialité, pourquoi nous la recommandons…">{{ old('description', $brand->description) }}</textarea>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @include('admin.shop.partials.ai-preview', ['field' => 'description'])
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
                        <div class="d-flex justify-content-between align-items-end gap-2">
                            <label for="guide" class="form-label fw-semibold">Guide de la marque</label>
                            @include('admin.shop.partials.ai-button', ['field' => 'guide'])
                        </div>
                        <textarea id="guide" name="guide" rows="8" class="form-control @error('guide') is-invalid @enderror" placeholder="Gammes, tailles, conseils pour choisir parmi ses produits… (les retours à la ligne sont conservés)">{{ old('guide', $brand->guide) }}</textarea>
                        <div class="form-text">Affiché sous les produits de la marque.</div>
                        @error('guide')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @include('admin.shop.partials.ai-preview', ['field' => 'guide'])
                    </div>

                    @if ($aiConfigured)
                        <div class="d-flex justify-content-end">@include('admin.shop.partials.ai-button', ['field' => 'faq'])</div>
                    @endif
                    @include('admin.shop.partials.faq-fields', ['faqItems' => $brand->faq])
                    @include('admin.shop.partials.ai-preview', ['field' => 'faq'])
                    @if ($aiConfigured)<div class="form-text">« Utiliser » la FAQ proposée remplace les questions ci-dessus.</div>@endif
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
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_featured" name="is_featured" value="1" @checked(old('is_featured', $brand->is_featured))>
                        <label class="form-check-label fw-semibold" for="is_featured">À la une</label>
                        <div class="form-text">Logo mis en avant en haut de « Toutes les marques » et sur l'accueil de la boutique.</div>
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
                    {{-- Aperçu : logo actuel, ou image choisie dans la Médiathèque --}}
                    <img src="{{ $brand->logo_url }}" alt="Logo {{ $brand->name }}" id="logoPreview" class="img-fluid border rounded bg-white p-2 mb-2 mx-auto {{ $brand->logo_url ? 'd-block' : 'd-none' }}" style="max-height: 120px; object-fit: contain;">
                    @if ($brand->logo_url)
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="remove_logo" value="1" id="remove_logo">
                            <label class="form-check-label small" for="remove_logo">Supprimer le logo</label>
                        </div>
                    @endif
                    <label for="logo" class="form-label small fw-semibold">{{ $brand->logo_url ? 'Remplacer le logo' : 'Envoyer le logo' }} (PNG, JPG ou WebP, 1 Mo)</label>
                    <input type="file" id="logo" name="logo" accept="image/png,image/jpeg,image/webp" class="form-control form-control-sm @error('logo') is-invalid @enderror">
                    <div class="form-text">Idéalement un PNG à fond transparent, format horizontal. À prendre dans l'espace presse de la marque.</div>
                    @error('logo')<div class="invalid-feedback">{{ $message }}</div>@enderror

                    {{-- Ou une image déjà envoyée dans la Médiathèque (copiée dans le dossier des logos à l'enregistrement) --}}
                    <div class="mt-3 pt-3 border-top">
                        <input type="hidden" name="media_id" id="media_id" value="{{ old('media_id') }}">
                        <button type="button" class="btn btn-outline-primary btn-sm w-100" data-bs-toggle="modal" data-bs-target="#mediaPicker">
                            <i class="fas fa-images me-1" aria-hidden="true"></i>Choisir dans la Médiathèque
                        </button>
                        <div class="small text-success mt-2 d-none" id="mediaChosen" aria-live="polite"></div>
                        @error('media_id')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

{{-- Fenêtre « Choisir dans la Médiathèque » : images JPG, PNG ou WebP (2 Mo au plus) --}}
<div class="modal fade" id="mediaPicker" tabindex="-1" aria-labelledby="mediaPickerTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="mediaPickerTitle">Choisir le logo dans la Médiathèque</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <label for="mediaSearch" class="visually-hidden">Rechercher une image</label>
                <input type="search" id="mediaSearch" class="form-control mb-3" placeholder="Rechercher par nom (ex. arena)…">
                <div class="row g-2" id="mediaGrid" data-url="{{ route('admin.shop-brands.media') }}"></div>
                <p class="text-muted small mt-3 mb-0 d-none" id="mediaEmpty">Aucune image trouvée. Envoyez d'abord le logo dans Admin → Médiathèque.</p>
                <div class="text-center mt-3"><button type="button" class="btn btn-outline-secondary btn-sm d-none" id="mediaMore">Voir plus d'images</button></div>
            </div>
        </div>
    </div>
</div>
@endsection

@include('admin.shop.partials.ai-script')

@push('scripts')
<script>
// Médiathèque : recherche, pages suivantes, choix d'une image comme logo
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('mediaPicker');
    const grid = document.getElementById('mediaGrid');
    const search = document.getElementById('mediaSearch');
    const more = document.getElementById('mediaMore');
    const empty = document.getElementById('mediaEmpty');
    if (!modal || !grid) return;
    let nextUrl = null, timer = null, loaded = false;

    const load = async (url, reset) => {
        const response = await fetch(url, { headers: { 'Accept': 'application/json' } });
        const json = await response.json();
        if (reset) grid.replaceChildren();
        json.data.forEach(media => {
            const col = document.createElement('div');
            col.className = 'col-4 col-md-3';
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'btn btn-light border w-100 p-2 h-100 d-flex flex-column align-items-center gap-1';
            const img = document.createElement('img');
            img.src = media.url;
            img.alt = '';
            img.loading = 'lazy';
            img.style.cssText = 'height:80px;max-width:100%;object-fit:contain;';
            const name = document.createElement('span');
            name.className = 'small text-truncate w-100';
            name.textContent = media.name;
            button.append(img, name);
            button.addEventListener('click', () => {
                document.getElementById('media_id').value = media.id;
                const preview = document.getElementById('logoPreview');
                preview.src = media.url;
                preview.classList.remove('d-none');
                preview.classList.add('d-block');
                const chosen = document.getElementById('mediaChosen');
                chosen.textContent = 'Image choisie : ' + media.name + ' (enregistrez pour l\'utiliser)';
                chosen.classList.remove('d-none');
                bootstrap.Modal.getInstance(modal).hide();
            });
            col.appendChild(button);
            grid.appendChild(col);
        });
        nextUrl = json.next_page_url;
        more.classList.toggle('d-none', !nextUrl);
        empty.classList.toggle('d-none', grid.children.length > 0);
    };
    const url = () => grid.dataset.url + '?search=' + encodeURIComponent(search.value.trim());

    modal.addEventListener('shown.bs.modal', () => { if (!loaded) { loaded = true; load(url(), true); } search.focus(); });
    search.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(() => load(url(), true), 300); });
    more.addEventListener('click', () => nextUrl && load(nextUrl, false));
});
</script>
@endpush
