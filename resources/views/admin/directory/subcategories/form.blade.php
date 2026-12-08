@extends('layouts.admin')

@section('title', $subcategory->exists ? 'Annuaire – Modifier la sous-catégorie' : 'Annuaire – Nouvelle sous-catégorie')
@section('page-title', $subcategory->exists ? 'Modifier la sous-catégorie' : 'Nouvelle sous-catégorie')
@section('page-description', 'Annuaire de liens')

@section('content')
@include('admin.directory._tabs')

<div class="card border-0 shadow-sm" style="max-width: 760px;">
    <div class="card-body p-4">
        @if ($categories->isEmpty())
            <div class="alert alert-warning mb-0">Créez d'abord une <a href="{{ route('admin.directory-categories.create') }}">catégorie</a>.</div>
        @else
        <form method="POST" action="{{ $subcategory->exists ? route('admin.directory-subcategories.update', $subcategory) : route('admin.directory-subcategories.store') }}">
            @csrf
            @if ($subcategory->exists) @method('PUT') @endif

            <div class="mb-3">
                <label for="directory_category_id" class="form-label fw-semibold">Catégorie *</label>
                <select id="directory_category_id" name="directory_category_id" class="form-select @error('directory_category_id') is-invalid @enderror" required>
                    @foreach ($categories as $c)
                        <option value="{{ $c->id }}" @selected((int) old('directory_category_id', $subcategory->directory_category_id) === $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
                @error('directory_category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
                <label for="name" class="form-label fw-semibold">Nom *</label>
                <input type="text" id="name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $subcategory->name) }}" maxlength="150" required>
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="row g-3 mb-4">
                <div class="col-sm-4">
                    <label for="sort_order" class="form-label fw-semibold">Ordre</label>
                    <input type="number" id="sort_order" name="sort_order" min="0" class="form-control" value="{{ old('sort_order', $subcategory->sort_order ?? 0) }}">
                </div>
                <div class="col-sm-8 d-flex align-items-end">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" @checked(old('is_active', $subcategory->is_active))>
                        <label class="form-check-label" for="is_active">Visible sur le site</label>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Enregistrer</button>
            <a href="{{ route('admin.directory-subcategories.index') }}" class="btn btn-outline-secondary">Annuler</a>
        </form>
        @endif
    </div>
</div>
@endsection
