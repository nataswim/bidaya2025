{{-- Onglets de l'annuaire (admin) --}}
@php $pending = \App\Models\DirectoryLink::pending()->count(); @endphp
<ul class="nav nav-tabs mb-4">
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('admin.directory-links.*') ? 'active' : '' }}" href="{{ route('admin.directory-links.index') }}">
            Liens
            @if ($pending)<span class="badge rounded-pill text-bg-danger ms-1" title="Propositions à valider">{{ $pending }}</span>@endif
        </a>
    </li>
    <li class="nav-item"><a class="nav-link {{ request()->routeIs('admin.directory-categories.*') ? 'active' : '' }}" href="{{ route('admin.directory-categories.index') }}">Catégories</a></li>
    <li class="nav-item"><a class="nav-link {{ request()->routeIs('admin.directory-subcategories.*') ? 'active' : '' }}" href="{{ route('admin.directory-subcategories.index') }}">Sous-catégories</a></li>
    <li class="nav-item ms-auto"><a class="nav-link" href="{{ route('directory.index') }}" target="_blank" rel="noopener">Voir l'annuaire <i class="fas fa-up-right-from-square small" aria-hidden="true"></i></a></li>
</ul>
