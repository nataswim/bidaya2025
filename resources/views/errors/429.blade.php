@extends('layouts.public')

@section('title', 'Trop de tentatives')

@section('content')
{{-- Affichée quand la limite de tentatives est atteinte (connexion, inscription, mot de passe oublié) --}}
<div class="min-vh-100 d-flex align-items-center bg-light">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-6 text-center">
                <div class="bg-primary bg-opacity-10 rounded-circle d-inline-flex align-items-center justify-content-center mb-4"
                     style="width: 150px; height: 150px;">
                    <i class="fas fa-hourglass-half fa-4x text-primary" aria-hidden="true"></i>
                </div>
                <h1 class="display-5 fw-bold mb-3">Trop de tentatives</h1>
                <p class="lead text-muted mb-4">
                    Par sécurité, patientez une minute avant de réessayer.
                </p>
                <a href="{{ route('home') }}" class="btn btn-primary">
                    <i class="fas fa-home me-2" aria-hidden="true"></i>Retour à l'accueil
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
