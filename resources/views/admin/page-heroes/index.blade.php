@extends('layouts.admin')

@section('title', 'Bandeaux des rubriques')
@section('page-title', 'Bandeaux des rubriques')
@section('page-description', 'Vidéo ou couleur derrière le titre des pages principales des rubriques')

@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col">Page</th>
                        <th scope="col">Arrière-plan</th>
                        <th scope="col">Couleur</th>
                        <th scope="col" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($pages as $page)
                        @php $hero = $page['hero']; @endphp
                        <tr>
                            <td class="fw-semibold">{{ $page['label'] }}</td>
                            <td>
                                @if ($hero?->hero_video_type === 'youtube')
                                    Vidéo YouTube <code>{{ $hero->hero_video }}</code>
                                @elseif ($hero?->hero_video_type === 'server')
                                    Vidéo du serveur <small class="text-muted">({{ basename($hero->hero_video) }})</small>
                                @elseif ($hero && $hero->hero_video_type === 'default' && $page['default'])
                                    Vidéo du site par défaut <small class="text-muted">({{ basename($page['default']) }})</small>
                                @elseif ($hero)
                                    Couleur seule
                                @elseif ($page['default'])
                                    Vidéo du site par défaut <small class="text-muted">({{ basename($page['default']) }})</small>
                                @else
                                    Couleur de la rubrique
                                @endif
                            </td>
                            <td>
                                @php $color = \App\Support\HeroBackground::color($hero, $page['rubric']); @endphp
                                <span class="d-inline-block rounded border align-middle me-1" style="width: 22px; height: 22px; background: {{ $color }};" aria-hidden="true"></span>
                                <code>{{ $color }}</code>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route($page['route']) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary">Voir la page</a>
                                <a href="{{ route('admin.page-heroes.edit', $page['key']) }}" class="btn btn-sm btn-primary">Modifier</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
<p class="small text-muted mt-3">
    Les catégories et sous-catégories se règlent dans leur propre formulaire (bloc « Arrière-plan du titre »).
</p>
@endsection
