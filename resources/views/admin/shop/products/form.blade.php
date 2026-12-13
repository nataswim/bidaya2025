@extends('layouts.admin')

@section('title', $product->exists ? 'Boutique – Modifier le produit' : 'Boutique – Nouveau produit')
@section('page-title', $product->exists ? 'Modifier le produit' : 'Nouveau produit')
@section('page-description', 'Boutique : produit Amazon en affiliation (aucun prix affiché sur le site)')

@section('content')
@include('admin.shop._tabs')

@php
    $featuresText = old('features', implode("\n", (array) $product->features));
    $prosText = old('pros', implode("\n", (array) $product->pros));
    $consText = old('cons', implode("\n", (array) $product->cons));
    $rating = (int) old('rating', $product->rating);
    $categoryId = (int) old('shop_category_id', $product->shop_category_id);
    $subcategoryId = (int) old('shop_subcategory_id', $product->shop_subcategory_id);
@endphp

{{-- Import depuis Amazon (nouveau produit) --}}
@unless ($product->exists)
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('admin.shop-products.create') }}" class="row g-2 align-items-end">
                <div class="col-md">
                    <label for="source" class="form-label fw-semibold mb-1">Importer depuis Amazon</label>
                    <input type="text" id="source" name="source" value="{{ old('source', request('source')) }}" class="form-control"
                           placeholder="Lien amazon.fr, amzn.to / amzn.eu, ou code produit (ex. B0B8YRG733)">
                </div>
                <div class="col-md-auto">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-download me-1" aria-hidden="true"></i>Importer</button>
                </div>
                @unless ($configured)
                    <div class="col-12 small text-danger">Connexion Amazon non configurée : seul le code produit sera lu (ajoutez les identifiants Creators API dans le .env).</div>
                @endunless
            </form>
        </div>
    </div>
@endunless

<form method="POST" action="{{ $product->exists ? route('admin.shop-products.update', $product) : route('admin.shop-products.store') }}" enctype="multipart/form-data"
      id="productForm" data-ai-url="{{ route('admin.shop-products.optimize') }}" data-product-id="{{ $product->id }}">
    @csrf
    @if ($product->exists) @method('PUT') @endif
    @if (! $product->exists && $product->image_url)
        <input type="hidden" name="imported" value="1">
    @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    @unless ($aiConfigured)
                        <p class="small text-muted mb-3"><i class="fas fa-circle-info me-1" aria-hidden="true"></i>Boutons « Optimiser avec l'IA » : ajoutez <code>ANTHROPIC_API_KEY</code> dans le .env pour les activer.</p>
                    @endunless
                    <div class="row g-3 mb-3">
                        <div class="col-sm-4">
                            <label for="asin" class="form-label fw-semibold">Code produit (ASIN) *</label>
                            <input type="text" id="asin" name="asin" class="form-control font-monospace @error('asin') is-invalid @enderror" value="{{ old('asin', $product->asin) }}" maxlength="10" required @readonly($product->exists)>
                            @error('asin')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-sm-8">
                            <label for="brand" class="form-label fw-semibold">Marque</label>
                            <input type="text" id="brand" name="brand" list="brandList" class="form-control @error('brand') is-invalid @enderror" value="{{ old('brand', $product->brand) }}" maxlength="120" autocomplete="off">
                            <datalist id="brandList">
                                @foreach ($brands as $brandName)<option value="{{ $brandName }}">@endforeach
                            </datalist>
                            <div class="form-text">Choisissez une marque existante ou tapez-en une nouvelle (sa fiche sera créée).</div>
                            @error('brand')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-end gap-2">
                            <label for="title" class="form-label fw-semibold">Titre *</label>
                            @include('admin.shop.products.partials.ai-button', ['field' => 'title'])
                        </div>
                        <input type="text" id="title" name="title" class="form-control @error('title') is-invalid @enderror" value="{{ old('title', $product->title) }}" maxlength="255" required>
                        <div class="form-text">Raccourcissez le titre Amazon pour le rendre lisible sur le site.</div>
                        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @include('admin.shop.products.partials.ai-preview', ['field' => 'title'])
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-end gap-2">
                            <label for="description" class="form-label fw-semibold">Description</label>
                            @include('admin.shop.products.partials.ai-button', ['field' => 'description'])
                        </div>
                        <textarea id="description" name="description" rows="7" class="form-control @error('description') is-invalid @enderror" placeholder="Votre avis, l'usage en natation, pour qui, comment choisir la taille…">{{ old('description', $product->description) }}</textarea>
                        <div class="form-text">Texte écrit pour Nataswim (les retours à la ligne sont conservés).</div>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @include('admin.shop.products.partials.ai-preview', ['field' => 'description'])
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-end gap-2">
                            <label for="features" class="form-label fw-semibold">Points clés / caractéristiques</label>
                            @include('admin.shop.products.partials.ai-button', ['field' => 'features'])
                        </div>
                        <textarea id="features" name="features" rows="6" class="form-control @error('features') is-invalid @enderror" placeholder="Un point par ligne">{{ $featuresText }}</textarea>
                        <div class="form-text">Un point par ligne (15 au plus). Importés depuis Amazon, modifiables.</div>
                        @error('features')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @include('admin.shop.products.partials.ai-preview', ['field' => 'features'])
                    </div>

                    {{-- Avis Nataswim : note et points forts / faibles (affichés sur la fiche et lus par Google) --}}
                    <fieldset class="border rounded-3 p-3 mb-3 bg-light">
                        <legend class="float-none w-auto px-2 fs-6 fw-semibold mb-0">Avis Nataswim</legend>
                        <div class="mb-3" style="max-width: 260px;">
                            <label for="rating" class="form-label small fw-semibold">Note</label>
                            <select id="rating" name="rating" class="form-select @error('rating') is-invalid @enderror">
                                <option value="">— Pas d'avis —</option>
                                @for ($i = 5; $i >= 1; $i--)
                                    <option value="{{ $i }}" @selected($rating === $i)>{{ str_repeat('★', $i) . str_repeat('☆', 5 - $i) }} ({{ $i }}/5)</option>
                                @endfor
                            </select>
                            @error('rating')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="d-flex justify-content-between align-items-end gap-2">
                            <span class="small text-muted mb-2">Points forts et faibles</span>
                            @include('admin.shop.products.partials.ai-button', ['field' => 'review'])
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="pros" class="form-label small fw-semibold">Points forts</label>
                                <textarea id="pros" name="pros" rows="4" class="form-control @error('pros') is-invalid @enderror" placeholder="Un point par ligne">{{ $prosText }}</textarea>
                            </div>
                            <div class="col-md-6">
                                <label for="cons" class="form-label small fw-semibold">Points faibles</label>
                                <textarea id="cons" name="cons" rows="4" class="form-control @error('cons') is-invalid @enderror" placeholder="Un point par ligne">{{ $consText }}</textarea>
                            </div>
                        </div>
                        @include('admin.shop.products.partials.ai-preview', ['field' => 'review'])
                        <div class="form-text">Votre avis réel sur le produit. Avec une note et au moins deux points (forts ou faibles), Google peut afficher les étoiles et les avantages / inconvénients dans ses résultats. L'IA peut proposer les points forts et faibles ; la note reste choisie par vous.</div>
                    </fieldset>

                    <div class="mb-0">
                        <label for="slug" class="form-label fw-semibold">Adresse (slug)</label>
                        <div class="input-group">
                            <span class="input-group-text">/boutique/produit/</span>
                            <input type="text" id="slug" name="slug" class="form-control @error('slug') is-invalid @enderror" value="{{ old('slug', $product->slug) }}" maxlength="190" placeholder="créée à partir du titre">
                            @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            {{-- Publication et rangement --}}
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <div class="mb-3">
                        <label for="status" class="form-label fw-semibold">État</label>
                        <select id="status" name="status" class="form-select">
                            <option value="draft" @selected(old('status', $product->status) === 'draft')>Brouillon (non visible)</option>
                            <option value="published" @selected(old('status', $product->status) === 'published')>Publié</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="shop_category_id" class="form-label fw-semibold">Catégorie</label>
                        <select id="shop_category_id" name="shop_category_id" class="form-select @error('shop_category_id') is-invalid @enderror">
                            <option value="">— Aucune —</option>
                            @foreach ($categories as $c)
                                <option value="{{ $c->id }}" @selected($categoryId === $c->id)>{{ $c->name }}</option>
                            @endforeach
                        </select>
                        @error('shop_category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @if ($categories->isEmpty())
                            <div class="form-text"><a href="{{ route('admin.shop-categories.create') }}">Créer une catégorie</a></div>
                        @endif
                    </div>
                    <div class="mb-3">
                        <label for="shop_subcategory_id" class="form-label fw-semibold">Sous-catégorie</label>
                        <select id="shop_subcategory_id" name="shop_subcategory_id" class="form-select">
                            <option value="">— Aucune —</option>
                            @foreach ($categories as $c)
                                @foreach ($c->subcategories as $sub)
                                    <option value="{{ $sub->id }}" data-category="{{ $c->id }}" @selected($subcategoryId === $sub->id)>{{ $sub->name }}</option>
                                @endforeach
                            @endforeach
                        </select>
                    </div>
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_featured" name="is_featured" value="1" @checked(old('is_featured', $product->is_featured))>
                        <label class="form-check-label fw-semibold" for="is_featured">À la une</label>
                        <div class="form-text">Affiché dans le bandeau « À la une » en bas des fiches produits.</div>
                    </div>
                    <div class="mb-4">
                        <label for="sort_order" class="form-label fw-semibold">Ordre</label>
                        <input type="number" id="sort_order" name="sort_order" min="0" class="form-control" value="{{ old('sort_order', $product->sort_order ?? 0) }}">
                    </div>
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1" aria-hidden="true"></i>Enregistrer</button>
                        <a href="{{ route('admin.shop-products.index') }}" class="btn btn-outline-secondary">Retour à la liste</a>
                    </div>
                </div>
            </div>

            {{-- Image --}}
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h2 class="h6 fw-semibold">Image</h2>
                    @if ($product->image)
                        <img src="{{ $product->image }}" alt="" class="img-fluid rounded border bg-white mb-2 d-block mx-auto" style="max-height: 220px; object-fit: contain;" referrerpolicy="no-referrer">
                        <p class="small text-muted text-center">{{ $product->image_path ? 'Votre photo' : 'Image Amazon' }}</p>
                    @endif
                    <div class="mb-2">
                        <label for="photo" class="form-label small fw-semibold">Remplacer par ma photo (JPG, PNG, WebP, 2 Mo)</label>
                        <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm @error('photo') is-invalid @enderror">
                        @error('photo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    @if ($product->image_path)
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="remove_photo" value="1" id="remove_photo">
                            <label class="form-check-label small" for="remove_photo">Supprimer ma photo (revenir à l'image Amazon)</label>
                        </div>
                    @endif
                    <label for="image_url" class="form-label small fw-semibold">Adresse de l'image Amazon</label>
                    <input type="url" id="image_url" name="image_url" class="form-control form-control-sm @error('image_url') is-invalid @enderror" value="{{ old('image_url', $product->image_url) }}" maxlength="500">
                    @error('image_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>

            @if ($product->exists)
                {{-- Liens et actualisation depuis Amazon --}}
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4 small">
                        <p class="mb-2"><strong>Clics vers Amazon :</strong> {{ $product->clicks }}</p>
                        @if ($product->imported_at)
                            <p class="mb-2 text-muted">Dernier import Amazon : {{ $product->imported_at->format('d/m/Y à H:i') }}</p>
                        @endif
                        <p class="mb-3"><a href="{{ $product->affiliate_url }}" target="_blank" rel="noopener sponsored nofollow">Voir sur Amazon (lien avec tag)</a></p>
                        <div class="d-grid gap-2">
                            <button type="submit" form="refreshImage" class="btn btn-sm btn-outline-primary">Actualiser l'image depuis Amazon</button>
                            <button type="submit" form="refreshAll" class="btn btn-sm btn-outline-secondary">Réimporter titre, marque et points clés</button>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</form>

@if ($product->exists)
    <form id="refreshImage" method="POST" action="{{ route('admin.shop-products.refresh', $product) }}">@csrf</form>
    <form id="refreshAll" method="POST" action="{{ route('admin.shop-products.refresh', $product) }}"
          onsubmit="return confirm('Remplacer le titre, la marque et les points clés par ceux d\'Amazon ? La description et votre photo ne changent pas.');">
        @csrf
        <input type="hidden" name="texts" value="1">
    </form>
@endif
@endsection

@push('scripts')
<script>
// Sous-catégories : seulement celles de la catégorie choisie
document.addEventListener('DOMContentLoaded', function () {
    const cat = document.getElementById('shop_category_id');
    const sub = document.getElementById('shop_subcategory_id');
    const filter = () => {
        sub.querySelectorAll('option[data-category]').forEach(o => {
            const ok = o.dataset.category === cat.value;
            o.hidden = !ok;
            if (!ok && o.selected) sub.value = '';
        });
    };
    cat.addEventListener('change', filter);
    filter();
});

// Boutons « Optimiser avec l'IA » : proposition affichée sous le champ, « Utiliser » la place dans le formulaire
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('productForm');
    if (!form || !form.querySelector('[data-ai-optimize]')) return;

    const value = id => (document.getElementById(id)?.value || '').trim();
    const set = (id, v) => { document.getElementById(id).value = v; };
    const token = document.querySelector('meta[name="csrf-token"]').content;

    // Contenu de la proposition (texte inséré sans HTML)
    const list = (title, items) => {
        const box = document.createElement('div');
        box.className = 'mb-2';
        if (title) {
            const h = document.createElement('div');
            h.className = 'fw-semibold';
            h.textContent = title;
            box.appendChild(h);
        }
        const ul = document.createElement('ul');
        ul.className = 'mb-0 ps-3';
        items.forEach(t => { const li = document.createElement('li'); li.textContent = t; ul.appendChild(li); });
        box.appendChild(ul);
        return box;
    };
    const text = (content, extra) => {
        const p = document.createElement('div');
        p.style.whiteSpace = 'pre-line';
        p.textContent = content;
        if (extra) {
            const s = document.createElement('div');
            s.className = 'text-muted mt-1';
            s.textContent = extra;
            p.appendChild(s);
        }
        return p;
    };
    const render = (field, p) => ({
        title: () => [text(p.title, 'Adresse : /boutique/produit/' + p.slug)],
        description: () => [text(p.description)],
        features: () => [list('', p.features)],
        review: () => [list('Points forts', p.pros || []), list('Points faibles', p.cons || [])],
    })[field]();
    const apply = (field, p) => ({
        title: () => { set('title', p.title); set('slug', p.slug); },
        description: () => set('description', p.description),
        features: () => set('features', p.features.join('\n')),
        review: () => { set('pros', (p.pros || []).join('\n')); set('cons', (p.cons || []).join('\n')); },
    })[field]();

    form.querySelectorAll('[data-ai-optimize]').forEach(button => {
        const field = button.dataset.aiOptimize;
        const preview = form.querySelector('[data-ai-preview="' + field + '"]');
        const label = button.querySelector('[data-ai-label]');
        const content = preview.querySelector('[data-ai-content]');
        const error = preview.querySelector('[data-ai-error]');
        const use = preview.querySelector('[data-ai-use]');
        let proposal = null;

        button.addEventListener('click', async () => {
            button.disabled = true;
            label.textContent = 'Optimisation…';
            const body = new FormData();
            body.append('field', field);
            body.append('product_id', form.dataset.productId || '');
            ['title', 'brand', 'description', 'features', 'pros', 'cons', 'shop_category_id', 'shop_subcategory_id']
                .forEach(id => body.append(id, value(id)));
            try {
                const response = await fetch(form.dataset.aiUrl, {
                    method: 'POST', body, headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                });
                const json = await response.json().catch(() => ({}));
                if (!response.ok) {
                    const first = json.errors ? Object.values(json.errors)[0][0] : null;
                    throw new Error(first || json.message || 'Erreur ' + response.status);
                }
                proposal = json.proposal;
                content.replaceChildren(...render(field, proposal));
                error.classList.add('d-none');
                use.classList.remove('d-none');
            } catch (e) {
                proposal = null;
                content.replaceChildren();
                error.textContent = e.message;
                error.classList.remove('d-none');
                use.classList.add('d-none');
            } finally {
                preview.classList.remove('d-none');
                button.disabled = false;
                label.textContent = "Optimiser avec l'IA";
            }
        });
        use.addEventListener('click', () => {
            if (proposal) apply(field, proposal);
            preview.classList.add('d-none');
        });
        preview.querySelector('[data-ai-dismiss]').addEventListener('click', () => preview.classList.add('d-none'));
    });
});
</script>
@endpush
