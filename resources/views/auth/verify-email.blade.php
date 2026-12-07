@extends('layouts.public')

@section('title', 'Vérification de l\'e-mail')
@section('meta_description', 'Vérifiez l\'adresse e-mail de votre compte Nataswim.')
@section('robots', 'noindex, follow')

@section('content')
<div class="d-flex align-items-center bg-light">
    <div class="container">
        <div class="row justify-content-center" style="margin-top: 30px; margin-bottom: 30px;">
            <div class="col-lg-5 col-md-7">
                <div class="card border-0 shadow-lg">
                    <div class="card-body p-5">
                        <h1 class="h4 fw-bold text-center mb-3">Vérifiez votre adresse e-mail</h1>
                        <p class="text-muted text-center small mb-4">
                            Merci de vous être inscrit ! Avant de commencer, veuillez vérifier votre adresse e-mail en cliquant sur le lien que nous venons de vous envoyer.
                            Si vous ne l'avez pas reçu, nous vous en enverrons un autre.
                        </p>

                        @if (session('status') == 'verification-link-sent')
                            <div class="alert alert-success small">
                                Un nouveau lien de vérification a été envoyé à l'adresse e-mail indiquée lors de votre inscription.
                            </div>
                        @endif

                        <form method="POST" action="{{ route('verification.send') }}">
                            @csrf
                            <div class="d-grid mb-3">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-paper-plane me-2"></i>Renvoyer l'e-mail de vérification
                                </button>
                            </div>
                        </form>

                        <form method="POST" action="{{ route('logout') }}" class="text-center">
                            @csrf
                            <button type="submit" class="btn btn-link btn-sm text-decoration-none">Se déconnecter</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
