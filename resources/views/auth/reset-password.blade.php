@extends('layouts.public')

@section('title', 'Nouveau mot de passe')
@section('meta_description', 'Choisissez un nouveau mot de passe pour votre compte Nataswim.')
@section('robots', 'noindex, follow')

@section('content')
<div class="d-flex align-items-center bg-light">
    <div class="container">
        <div class="row justify-content-center" style="margin-top: 30px; margin-bottom: 30px;">
            <div class="col-lg-5 col-md-7">
                <div class="card border-0 shadow-lg">
                    <div class="card-body p-5">
                        <h1 class="h4 fw-bold text-center mb-4">Choisissez un nouveau mot de passe</h1>

                        <form method="POST" action="{{ route('password.store') }}">
                            @csrf

                            <!-- Jeton reçu par e-mail -->
                            <input type="hidden" name="token" value="{{ $request->route('token') }}">

                            <div class="mb-3">
                                <label for="email" class="form-label fw-semibold">Email</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0">
                                        <i class="fas fa-envelope text-muted"></i>
                                    </span>
                                    <input type="email" name="email" id="email" value="{{ old('email', $request->email) }}"
                                           class="form-control border-start-0 @error('email') is-invalid @enderror"
                                           required autocomplete="username">
                                    @error('email')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label fw-semibold">Nouveau mot de passe</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0">
                                        <i class="fas fa-lock text-muted"></i>
                                    </span>
                                    <input type="password" name="password" id="password"
                                           class="form-control border-start-0 @error('password') is-invalid @enderror"
                                           placeholder="••••••••" required autofocus autocomplete="new-password">
                                    @error('password')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="password_confirmation" class="form-label fw-semibold">Confirmer le mot de passe</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0">
                                        <i class="fas fa-lock text-muted"></i>
                                    </span>
                                    <input type="password" name="password_confirmation" id="password_confirmation"
                                           class="form-control border-start-0 @error('password_confirmation') is-invalid @enderror"
                                           placeholder="••••••••" required autocomplete="new-password">
                                    @error('password_confirmation')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="d-grid mb-3">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-key me-2"></i>Réinitialiser le mot de passe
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
