@extends('layouts.public')

{{-- Annuaire : bas de page simple « Retour à l'accueil » (comme les pages Outils) --}}
@section('simple_footer', '1')

@section('title', 'Proposer un lien – Annuaire de liens utiles')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/annuaire.css') . '?v=' . filemtime(public_path('css/annuaire.css')) }}">
@endpush

@section('content')
<section class="py-4 text-white text-center nataswim-titre3">
    <div class="container-lg">
        <h1 class="fw-bold mb-2">Proposer un lien</h1>
        <p class="lead mb-0">Vous connaissez un site utile ? Proposez-le : il sera vérifié par l'équipe avant publication.</p>
    </div>
</section>

<section class="py-5 bg-light">
    <div class="container-lg" style="max-width: 760px;">
        <nav aria-label="Fil d'Ariane" class="mb-3">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('tools.index') }}">Outils</a></li>
                <li class="breadcrumb-item"><a href="{{ route('directory.index') }}">Annuaire</a></li>
                <li class="breadcrumb-item active" aria-current="page">Proposer un lien</li>
            </ol>
        </nav>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                @if ($categories->isEmpty())
                    <p class="mb-0 text-muted">L'annuaire est en cours de préparation : revenez bientôt.</p>
                @else
                <form method="POST" action="{{ route('directory.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="directory_subcategory_id" class="form-label fw-semibold">Thématique *</label>
                        <select id="directory_subcategory_id" name="directory_subcategory_id" required class="form-select @error('directory_subcategory_id') is-invalid @enderror">
                            <option value="">Choisir…</option>
                            @foreach ($categories as $c)
                                <optgroup label="{{ $c->name }}">
                                    @foreach ($c->subcategories as $sub)
                                        <option value="{{ $sub->id }}" @selected((int) old('directory_subcategory_id') === $sub->id)>{{ $sub->name }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        @error('directory_subcategory_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="title" class="form-label fw-semibold">Nom du site *</label>
                        <input type="text" id="title" name="title" maxlength="150" required class="form-control @error('title') is-invalid @enderror" value="{{ old('title') }}">
                        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="url" class="form-label fw-semibold">Adresse *</label>
                        <input type="url" id="url" name="url" maxlength="500" required placeholder="https://…" class="form-control @error('url') is-invalid @enderror" value="{{ old('url') }}">
                        @error('url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-4">
                        <label for="description" class="form-label fw-semibold">Pourquoi ce site est-il utile ?</label>
                        <textarea id="description" name="description" rows="3" maxlength="300" class="form-control @error('description') is-invalid @enderror">{{ old('description') }}</textarea>
                        <div class="form-text">300 caractères au plus.</div>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <button type="submit" class="dir-propose">Envoyer ma proposition</button>
                    <a href="{{ route('directory.index') }}" class="btn btn-link">Annuler</a>
                </form>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
