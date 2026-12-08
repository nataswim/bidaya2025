@extends('layouts.admin')

@section('title', 'Annuaire – Sous-catégories')
@section('page-title', 'Annuaire de liens')
@section('page-description', 'Sous-catégories de l\'annuaire')

@section('content')
@include('admin.directory._tabs')

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white p-3">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-sm-6 col-lg-4">
                <select name="category" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="Filtrer par catégorie">
                    <option value="">Toutes les catégories</option>
                    @foreach ($categories as $c)
                        <option value="{{ $c->id }}" @selected($categoryId === $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col text-end">
                <a href="{{ route('admin.directory-subcategories.create', $categoryId ? ['category' => $categoryId] : []) }}" class="btn btn-primary btn-sm"><i class="fas fa-plus me-1" aria-hidden="true"></i>Nouvelle sous-catégorie</a>
            </div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr><th>Catégorie</th><th>Ordre</th><th>Sous-catégorie</th><th class="text-center">Liens</th><th>État</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
                @forelse ($subcategories as $sub)
                    <tr>
                        <td class="text-muted small">{{ $sub->category->name }}</td>
                        <td>{{ $sub->sort_order }}</td>
                        <td><strong>{{ $sub->name }}</strong></td>
                        <td class="text-center"><a href="{{ route('admin.directory-links.index', ['category' => $sub->directory_category_id]) }}">{{ $sub->links_count }}</a></td>
                        <td>{!! $sub->is_active ? '<span class="badge text-bg-success">Active</span>' : '<span class="badge text-bg-secondary">Masquée</span>' !!}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('admin.directory-subcategories.edit', $sub) }}" class="btn btn-outline-primary btn-sm">Modifier</a>
                            <form method="POST" action="{{ route('admin.directory-subcategories.destroy', $sub) }}" class="d-inline"
                                  onsubmit="return confirm('Supprimer cette sous-catégorie et tous ses liens ?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Aucune sous-catégorie.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
