@extends('layouts.admin')

@section('title', 'Annuaire – Catégories')
@section('page-title', 'Annuaire de liens')
@section('page-description', 'Catégories de l\'annuaire (ordre d\'affichage, activation)')

@section('content')
@include('admin.directory._tabs')

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center p-3">
        <h2 class="h5 mb-0">{{ $categories->count() }} catégorie(s)</h2>
        <a href="{{ route('admin.directory-categories.create') }}" class="btn btn-primary btn-sm"><i class="fas fa-plus me-1" aria-hidden="true"></i>Nouvelle catégorie</a>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr><th>Ordre</th><th>Catégorie</th><th class="text-center">Sous-catégories</th><th class="text-center">Liens</th><th>État</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
                @forelse ($categories as $category)
                    <tr>
                        <td>{{ $category->sort_order }}</td>
                        <td>
                            <strong>{{ $category->name }}</strong>
                            @if ($category->description)<div class="small text-muted">{{ $category->description }}</div>@endif
                        </td>
                        <td class="text-center"><a href="{{ route('admin.directory-subcategories.index', ['category' => $category->id]) }}">{{ $category->subcategories_count }}</a></td>
                        <td class="text-center"><a href="{{ route('admin.directory-links.index', ['category' => $category->id]) }}">{{ $category->links_count }}</a></td>
                        <td>{!! $category->is_active ? '<span class="badge text-bg-success">Active</span>' : '<span class="badge text-bg-secondary">Masquée</span>' !!}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('admin.directory-categories.edit', $category) }}" class="btn btn-outline-primary btn-sm">Modifier</a>
                            <form method="POST" action="{{ route('admin.directory-categories.destroy', $category) }}" class="d-inline"
                                  onsubmit="return confirm('Supprimer cette catégorie, ses sous-catégories et tous leurs liens ?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Aucune catégorie. Créez-en une, ou importez le contenu de départ : <code>php artisan directory:import</code></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
