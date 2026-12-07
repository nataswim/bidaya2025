@extends('layouts.public')

@section('title', 'Mot de passe oublié')
@section('meta_description', 'Réinitialisez le mot de passe de votre compte Nataswim.')
@section('robots', 'noindex, follow')

@section('content')
<div class="d-flex align-items-center bg-light">
    <div class="container">
        <div class="row justify-content-center" style="margin-top: 30px; margin-bottom: 30px;">
            <div class="col-lg-5 col-md-7">
                <div class="card border-0 shadow-lg">
                    <div class="card-body p-5">
                        <h1 class="h4 fw-bold text-center mb-3">Mot de passe oublié ?</h1>
                        <p class="text-muted text-center small mb-4">
                            Indiquez l'adresse e-mail de votre compte : nous vous enverrons un lien pour choisir un nouveau mot de passe.
                        </p>

                        @if (session('status'))
                            <div class="alert alert-success small">{{ session('status') }}</div>
                        @endif

                        <form method="POST" action="{{ route('password.email') }}">
                            @csrf

                            <div class="mb-3">
                                <label for="email" class="form-label fw-semibold">Email</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0">
                                        <i class="fas fa-envelope text-muted"></i>
                                    </span>
                                    <input type="email" name="email" id="email" value="{{ old('email') }}"
                                           class="form-control border-start-0 @error('email') is-invalid @enderror"
                                           placeholder="votre@email.com" required autofocus>
                                    @error('email')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="d-grid mb-3">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-paper-plane me-2"></i>Envoyer le lien
                                </button>
                            </div>
                        </form>

                        <p class="text-center small mb-0">
                            <a href="{{ route('login') }}" class="text-decoration-none">Retour à la connexion</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
