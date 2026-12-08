@extends('layouts.admin')

@section('title', $link->exists ? 'Annuaire – Modifier le lien' : 'Annuaire – Nouveau lien')
@section('page-title', $link->exists ? 'Modifier le lien' : 'Nouveau lien')
@section('page-description', 'Annuaire de liens')

@section('content')
@include('admin.directory._tabs')

<div class="card border-0 shadow-sm" style="max-width: 820px;">
    <div class="card-body p-4">
        @if ($categories->flatMap->subcategories->isEmpty())
            <div class="alert alert-warning mb-0">Créez d'abord une <a href="{{ route('admin.directory-subcategories.create') }}">sous-catégorie</a>.</div>
        @else
        @if ($link->exists && $link->proposer)
            <div class="alert alert-info">Proposé par <strong>{{ $link->proposer->full_name }}</strong> le {{ $link->created_at->format('d/m/Y') }}.</div>
        @endif

        <form method="POST" enctype="multipart/form-data"
              action="{{ $link->exists ? route('admin.directory-links.update', $link) : route('admin.directory-links.store') }}">
            @csrf
            @if ($link->exists) @method('PUT') @endif

            <div class="mb-3">
                <label for="directory_subcategory_id" class="form-label fw-semibold">Classement *</label>
                <select id="directory_subcategory_id" name="directory_subcategory_id" class="form-select @error('directory_subcategory_id') is-invalid @enderror" required>
                    <option value="">Choisir une sous-catégorie…</option>
                    @foreach ($categories as $c)
                        <optgroup label="{{ $c->name }}">
                            @foreach ($c->subcategories as $sub)
                                <option value="{{ $sub->id }}" @selected((int) old('directory_subcategory_id', $link->directory_subcategory_id) === $sub->id)>{{ $sub->name }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                @error('directory_subcategory_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="title" class="form-label fw-semibold">Titre *</label>
                    <input type="text" id="title" name="title" maxlength="150" required class="form-control @error('title') is-invalid @enderror" value="{{ old('title', $link->title) }}">
                    @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="url" class="form-label fw-semibold">Adresse *</label>
                    <input type="url" id="url" name="url" maxlength="500" required placeholder="https://…" class="form-control @error('url') is-invalid @enderror" value="{{ old('url', $link->url) }}">
                    @error('url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="mb-3">
                <label for="description" class="form-label fw-semibold">Petite description</label>
                <textarea id="description" name="description" rows="2" maxlength="300" class="form-control @error('description') is-invalid @enderror">{{ old('description', $link->description) }}</textarea>
                <div class="form-text">300 caractères au plus.</div>
                @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="row g-3 mb-3">
                <div class="col-sm-4">
                    <label for="stars" class="form-label fw-semibold">Note *</label>
                    <select id="stars" name="stars" class="form-select">
                        @for ($s = 5; $s >= 1; $s--)
                            <option value="{{ $s }}" @selected((int) old('stars', $link->stars) === $s)>{{ str_repeat('★', $s) . str_repeat('☆', 5 - $s) }} ({{ $s }}/5)</option>
                        @endfor
                    </select>
                </div>
                <div class="col-sm-4">
                    <label for="status" class="form-label fw-semibold">État</label>
                    <select id="status" name="status" class="form-select">
                        <option value="published" @selected(old('status', $link->status) === 'published')>Publié</option>
                        <option value="pending" @selected(old('status', $link->status) === 'pending')>À valider (masqué)</option>
                    </select>
                </div>
                <div class="col-sm-4">
                    <label for="sort_order" class="form-label fw-semibold">Ordre</label>
                    <input type="number" id="sort_order" name="sort_order" min="0" class="form-control" value="{{ old('sort_order', $link->sort_order ?? 0) }}">
                </div>
            </div>

            <fieldset class="border rounded p-3 mb-4">
                <legend class="fs-6 fw-semibold float-none w-auto px-2 mb-0">Icône du site</legend>
                <div class="d-flex align-items-center gap-3 mb-2">
                    @if ($link->icon_url)
                        <img src="{{ $link->icon_url }}" alt="Icône actuelle" width="32" height="32" class="rounded border">
                    @else
                        <span class="text-muted small">Aucune icône : l'icône par défaut est affichée.</span>
                    @endif
                </div>
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" id="fetch_icon" name="fetch_icon" value="1" @checked(old('fetch_icon', ! $link->icon_path))>
                    <label class="form-check-label" for="fetch_icon">Récupérer automatiquement l'icône du site à l'enregistrement</label>
                </div>
                <label for="icon" class="form-label small mb-1">… ou envoyer une image (PNG, JPG, GIF, WEBP, ICO – 300 Ko max)</label>
                <input type="file" id="icon" name="icon" accept=".png,.jpg,.jpeg,.gif,.webp,.ico" class="form-control form-control-sm @error('icon') is-invalid @enderror">
                @error('icon')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </fieldset>

            <button type="submit" class="btn btn-primary">Enregistrer</button>
            <a href="{{ route('admin.directory-links.index') }}" class="btn btn-outline-secondary">Annuler</a>
        </form>
        @endif
    </div>
</div>
@endsection
