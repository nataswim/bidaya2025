@extends('layouts.admin')

@section('title', 'Annuaire – Liens')
@section('page-title', 'Annuaire de liens')
@section('page-description', 'Liens publiés, propositions des membres à valider, notes et clics')

@section('content')
@include('admin.directory._tabs')

<div class="row g-3 mb-3">
    <div class="col-sm-4"><div class="card border-0 shadow-sm"><div class="card-body py-2"><small class="text-muted">Liens</small><div class="h4 mb-0">{{ $links->total() }}</div></div></div></div>
    <div class="col-sm-4"><div class="card border-0 shadow-sm"><div class="card-body py-2"><small class="text-muted">Propositions à valider</small><div class="h4 mb-0 {{ $pendingCount ? 'text-danger' : '' }}">{{ $pendingCount }}</div></div></div></div>
    <div class="col-sm-4"><div class="card border-0 shadow-sm"><div class="card-body py-2"><small class="text-muted">Clics au total</small><div class="h4 mb-0">{{ number_format($totalClicks, 0, ',', ' ') }}</div></div></div></div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white p-3">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-3">
                <input type="search" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="Titre, adresse, description…" aria-label="Rechercher">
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
                    <option value="">Tous</option>
                    <option value="published" @selected($status === 'published')>Publiés</option>
                    <option value="pending" @selected($status === 'pending')>À valider ({{ $pendingCount }})</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="sort" class="form-select form-select-sm" aria-label="Tri">
                    <option value="order" @selected($sort === 'order')>Plus récents</option>
                    <option value="clicks" @selected($sort === 'clicks')>Les plus cliqués</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-outline-secondary btn-sm">Filtrer</button>
                <a href="{{ route('admin.directory-links.create') }}" class="btn btn-primary btn-sm ms-auto"><i class="fas fa-plus" aria-hidden="true"></i> Lien</a>
            </div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr><th>Lien</th><th>Classement</th><th>Note</th><th class="text-center">Clics</th><th>État</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
                @forelse ($links as $link)
                    <tr class="{{ $link->isPublished() ? '' : 'table-warning' }}">
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                @if ($link->icon_url)
                                    <img src="{{ $link->icon_url }}" alt="" width="24" height="24" class="rounded" loading="lazy">
                                @else
                                    <span class="text-muted" style="width:24px;text-align:center" title="Pas d'icône"><i class="fas fa-globe" aria-hidden="true"></i></span>
                                @endif
                                <div>
                                    <strong>{{ $link->title }}</strong>
                                    <div class="small"><a href="{{ $link->url }}" target="_blank" rel="noopener nofollow">{{ $link->domain }}</a></div>
                                    @if ($link->proposer)
                                        <div class="small text-muted">Proposé par {{ $link->proposer->full_name }}</div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="small text-muted">{{ $link->subcategory->category->name }}<br>› {{ $link->subcategory->name }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.directory-links.stars', $link) }}">
                                @csrf @method('PATCH')
                                <select name="stars" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()" aria-label="Note de {{ $link->title }}">
                                    @for ($s = 1; $s <= 5; $s++)
                                        <option value="{{ $s }}" @selected($link->stars === $s)>{{ str_repeat('★', $s) }}</option>
                                    @endfor
                                </select>
                            </form>
                        </td>
                        <td class="text-center fw-semibold">{{ $link->clicks }}</td>
                        <td>{!! $link->isPublished() ? '<span class="badge text-bg-success">Publié</span>' : '<span class="badge text-bg-warning">À valider</span>' !!}</td>
                        <td class="text-end text-nowrap">
                            @unless ($link->isPublished())
                                <form method="POST" action="{{ route('admin.directory-links.approve', $link) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-success btn-sm">Valider</button>
                                </form>
                            @endunless
                            <a href="{{ route('admin.directory-links.edit', $link) }}" class="btn btn-outline-primary btn-sm">Modifier</a>
                            <form method="POST" action="{{ route('admin.directory-links.icon', $link) }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-outline-secondary btn-sm" title="Recharger l'icône du site">Icône</button>
                            </form>
                            <form method="POST" action="{{ route('admin.directory-links.destroy', $link) }}" class="d-inline"
                                  onsubmit="return confirm('{{ $link->isPublished() ? 'Supprimer ce lien ?' : 'Refuser et supprimer cette proposition ?' }}');">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger btn-sm">{{ $link->isPublished() ? 'Supprimer' : 'Refuser' }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Aucun lien.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($links->hasPages())
        <div class="card-footer bg-white">{{ $links->links() }}</div>
    @endif
</div>
@endsection
