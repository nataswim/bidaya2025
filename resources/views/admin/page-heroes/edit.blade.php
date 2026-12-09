@extends('layouts.admin')

@section('title', 'Bandeau ' . $page[0])
@section('page-title', 'Bandeau : ' . $page[0])
@section('page-description', 'Vidéo ou couleur derrière le titre de la page principale')

@section('content')
<form method="POST" action="{{ route('admin.page-heroes.update', $key) }}" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    <div class="row">
        <div class="col-lg-8">
            @include('admin.partials.hero-fields', ['heroModel' => $hero->exists ? $hero : null, 'rubric' => $page[1], 'defaultVideo' => $page[2]])
        </div>
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm mt-4 mt-lg-0">
                <div class="card-body p-4 d-grid gap-2">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2" aria-hidden="true"></i>Enregistrer</button>
                    <a href="{{ route('admin.page-heroes.index') }}" class="btn btn-outline-secondary">Retour</a>
                    <a href="{{ route($page[3]) }}" target="_blank" rel="noopener" class="btn btn-link">Voir la page</a>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
