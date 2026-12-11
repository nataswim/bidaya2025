@extends('layouts.admin')

@section('title', $category->exists ? 'Boutique – Modifier la catégorie' : 'Boutique – Nouvelle catégorie')
@section('page-title', $category->exists ? 'Modifier la catégorie' : 'Nouvelle catégorie')
@section('page-description', 'Boutique')

@section('content')
@include('admin.shop._tabs')

<div class="card border-0 shadow-sm" style="max-width: 900px;">
    <div class="card-body p-4">
        <form method="POST" action="{{ $category->exists ? route('admin.shop-categories.update', $category) : route('admin.shop-categories.store') }}">
            @csrf
            @if ($category->exists) @method('PUT') @endif

            <div class="mb-3">
                <label for="name" class="form-label fw-semibold">Nom *</label>
                <input type="text" id="name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $category->name) }}" maxlength="150" required>
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
                <label for="slug" class="form-label fw-semibold">Adresse (slug)</label>
                <div class="input-group">
                    <span class="input-group-text">/boutique/</span>
                    <input type="text" id="slug" name="slug" class="form-control @error('slug') is-invalid @enderror" value="{{ old('slug', $category->slug) }}" maxlength="170" placeholder="créée à partir du nom">
                    @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="mb-3">
                <label for="description" class="form-label fw-semibold">Description courte</label>
                <textarea id="description" name="description" rows="2" maxlength="300" class="form-control @error('description') is-invalid @enderror">{{ old('description', $category->description) }}</textarea>
                @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            {{-- Guide d'achat et FAQ (référencement Google et moteurs IA) --}}
            <div class="mb-3">
                <label for="guide" class="form-label fw-semibold">Guide d'achat</label>
                <textarea id="guide" name="guide" rows="10" class="form-control @error('guide') is-invalid @enderror" placeholder="Comment choisir : niveau, usage, taille, matière, entretien… (les retours à la ligne sont conservés)">{{ old('guide', $category->guide) }}</textarea>
                <div class="form-text">Affiché sous les produits de la catégorie. Un texte de 300 à 800 mots est idéal.</div>
                @error('guide')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            @php
                $faqRows = collect(old('faq', $category->faq ?? []))->values();
                if ($faqRows->isEmpty()) { $faqRows = collect([['q' => '', 'a' => '']]); }
            @endphp
            <fieldset class="mb-4">
                <legend class="form-label fw-semibold fs-6 mb-1">Questions fréquentes (10 au plus)</legend>
                <div class="form-text mb-2">Une question précise et une réponse courte. Les lignes vides sont ignorées.</div>
                <div id="faqRows">
                    @foreach ($faqRows as $i => $row)
                        <div class="border rounded-3 p-3 mb-2 faq-row">
                            <label class="form-label small mb-1" for="faq_{{ $i }}_q">Question</label>
                            <input type="text" id="faq_{{ $i }}_q" name="faq[{{ $i }}][q]" class="form-control form-control-sm mb-2" value="{{ $row['q'] ?? '' }}" maxlength="255">
                            <label class="form-label small mb-1" for="faq_{{ $i }}_a">Réponse</label>
                            <textarea id="faq_{{ $i }}_a" name="faq[{{ $i }}][a]" rows="2" class="form-control form-control-sm" maxlength="2000">{{ $row['a'] ?? '' }}</textarea>
                            <button type="button" class="btn btn-link btn-sm text-danger px-0 mt-1" data-faq-remove>Retirer cette question</button>
                        </div>
                    @endforeach
                </div>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="faqAdd"><i class="fas fa-plus me-1" aria-hidden="true"></i>Ajouter une question</button>
                @error('faq')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </fieldset>

            <div class="row g-3 mb-4">
                <div class="col-sm-4">
                    <label for="sort_order" class="form-label fw-semibold">Ordre</label>
                    <input type="number" id="sort_order" name="sort_order" min="0" class="form-control" value="{{ old('sort_order', $category->sort_order ?? 0) }}">
                </div>
                <div class="col-sm-8 d-flex align-items-end">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" @checked(old('is_active', $category->is_active))>
                        <label class="form-check-label" for="is_active">Visible sur le site</label>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Enregistrer</button>
            <a href="{{ route('admin.shop-categories.index') }}" class="btn btn-outline-secondary">Annuler</a>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
// FAQ de la catégorie : ajouter / retirer des questions (10 au plus)
document.addEventListener('DOMContentLoaded', function () {
    const box = document.getElementById('faqRows');
    const add = document.getElementById('faqAdd');
    if (!box || !add) return;
    let next = box.querySelectorAll('.faq-row').length;
    add.addEventListener('click', () => {
        if (box.querySelectorAll('.faq-row').length >= 10) return;
        const i = next++;
        const row = document.createElement('div');
        row.className = 'border rounded-3 p-3 mb-2 faq-row';
        row.innerHTML = `<label class="form-label small mb-1" for="faq_${i}_q">Question</label>
            <input type="text" id="faq_${i}_q" name="faq[${i}][q]" class="form-control form-control-sm mb-2" maxlength="255">
            <label class="form-label small mb-1" for="faq_${i}_a">Réponse</label>
            <textarea id="faq_${i}_a" name="faq[${i}][a]" rows="2" class="form-control form-control-sm" maxlength="2000"></textarea>
            <button type="button" class="btn btn-link btn-sm text-danger px-0 mt-1" data-faq-remove>Retirer cette question</button>`;
        box.appendChild(row);
        row.querySelector('input').focus();
    });
    box.addEventListener('click', e => {
        if (e.target.matches('[data-faq-remove]')) e.target.closest('.faq-row').remove();
    });
});
</script>
@endpush
