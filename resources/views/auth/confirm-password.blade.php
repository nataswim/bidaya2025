@extends('layouts.public')

@section('title', 'Confirmation du mot de passe')
@section('meta_description', 'Confirmez votre mot de passe pour accéder à cette zone sécurisée.')
@section('robots', 'noindex, follow')

@section('content')
<div class="d-flex align-items-center bg-light">
    <div class="container">
        <div class="row justify-content-center" style="margin-top: 30px; margin-bottom: 30px;">
            <div class="col-lg-5 col-md-7">
                <div class="card border-0 shadow-lg">
                    <div class="card-body p-5">
                        <h1 class="h4 fw-bold text-center mb-3">Confirmez votre mot de passe</h1>
                        <p class="text-muted text-center small mb-4">
                            Cette zone est sécurisée. Veuillez confirmer votre mot de passe avant de continuer.
                        </p>

                        <form method="POST" action="{{ route('password.confirm') }}">
                            @csrf

                            <div class="mb-3">
                                <label for="password" class="form-label fw-semibold">Mot de passe</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0">
                                        <i class="fas fa-lock text-muted"></i>
                                    </span>
                                    <input type="password" name="password" id="password"
                                           class="form-control border-start-0 @error('password') is-invalid @enderror"
                                           placeholder="••••••••" required autofocus autocomplete="current-password">
                                    @error('password')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="d-grid mb-3">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-check me-2"></i>Confirmer
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
