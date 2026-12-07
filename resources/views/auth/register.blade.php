@extends('layouts.public')

@section('title', 'Inscription')
@section('meta_description', 'Créez votre compte Nataswim et accédez aux contenus d\'entraînement en natation, triathlon et préparation physique.')

@section('content')
<div class="min-vh-100 d-flex align-items-center bg-light py-5">
    <div class="container">
        <div class="row justify-content-center" style="margin-top: 30px; margin-bottom: 30px;">
            <div class="col-lg-8 col-md-10">
                <div class="card border-0 shadow-lg">
                    <div class="card-body p-5">
                        <!-- Logo et titre -->
                        <div class="text-center mb-4">
                            <div class="text-center">
                                <div class="position-relative d-inline-block bg-white rounded-circle">
                                    <a href="{{ route('public.categories.index') }}"> <img src="{{ asset('assets/images/team/nataswim_app_logo_2.png') }}"
                                            alt="nataswim application pour tous"
                                            class="img-fluid"
                                            style="max-width: 200px;height: auto;box-shadow: 0 0 40px rgba(255,255,255,.8),0 0 10px #fff;border-radius: 100%;"></a>
                                </div>
                            </div>
                            <h2 class="fw-bold">Inscription</h2>
                            <p class="text-muted">Votre adresse e-mail doit être valide pour confirmer votre inscription. Votre mot de passe est strictement confidentiel : nous ne le stockons jamais en clair et n’y avons pas accès. Vos données sont protégées et chiffrées.</p>
                        </div>

                        <form method="POST" action="{{ route('register') }}" id="registerForm">
                            @csrf

                            <!-- SECTION 1 : Informations de compte -->
                            <div class="mb-5">
                                <h5 class="fw-bold mb-3 pb-2 border-bottom text-primary">
                                    <i class="fas fa-user-circle me-2"></i>Informations de compte
                                </h5>

                                <!-- Nom complet -->
                                <div class="mb-3">
                                    <label for="name" class="form-label fw-semibold">
                                        Nom complet <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light border-end-0">
                                            <i class="fas fa-user text-muted"></i>
                                        </span>
                                        <input type="text" name="name" id="name"
                                            value="{{ old('name') }}"
                                            class="form-control border-start-0 @error('name') is-invalid @enderror"
                                            placeholder="Jean Dupont" required autofocus>
                                        @error('name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <!-- Email -->
                                <div class="mb-3">
                                    <label for="email" class="form-label fw-semibold">
                                        Adresse email <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light border-end-0">
                                            <i class="fas fa-envelope text-muted"></i>
                                        </span>
                                        <input type="email" name="email" id="email"
                                            value="{{ old('email') }}"
                                            class="form-control border-start-0 @error('email') is-invalid @enderror"
                                            placeholder="jean@example.com" required>
                                        @error('email')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <!-- Mot de passe -->
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="password" class="form-label fw-semibold">
                                            Mot de passe <span class="text-danger">*</span>
                                        </label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light border-end-0">
                                                <i class="fas fa-lock text-muted"></i>
                                            </span>
                                            <input type="password" name="password" id="password"
                                                class="form-control border-start-0 @error('password') is-invalid @enderror"
                                                placeholder="••••••••" required>
                                            @error('password')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="password_confirmation" class="form-label fw-semibold">
                                            Confirmer le mot de passe <span class="text-danger">*</span>
                                        </label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light border-end-0">
                                                <i class="fas fa-lock text-muted"></i>
                                            </span>
                                            <input type="password" name="password_confirmation"
                                                id="password_confirmation"
                                                class="form-control border-start-0"
                                                placeholder="••••••••" required>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- SECTION 2 : Informations personnelles -->
                            <div class="mb-5">
                                <h5 class="fw-bold mb-3 pb-2 border-bottom text-primary">
                                    <i class="fas fa-id-card me-2"></i>Informations personnelles
                                </h5>

                                <!-- Nom d'utilisateur -->
                                <div class="mb-3">
                                    <label for="username" class="form-label fw-semibold">
                                        Nom d'utilisateur <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light border-end-0">
                                            <i class="fas fa-at text-muted"></i>
                                        </span>
                                        <input type="text" name="username" id="username"
                                            value="{{ old('username') }}"
                                            class="form-control border-start-0 @error('username') is-invalid @enderror"
                                            placeholder="jean_dupont" required>
                                        @error('username')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <small class="text-muted">Sans espaces ni caractères spéciaux (tirets et underscores autorisés)</small>
                                </div>

                                <!-- Prénom et Nom -->
                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label for="first_name" class="form-label fw-semibold">
                                            Prénom <span class="text-danger">*</span>
                                        </label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light border-end-0">
                                                <i class="fas fa-user text-muted"></i>
                                            </span>
                                            <input type="text" name="first_name" id="first_name"
                                                value="{{ old('first_name') }}"
                                                class="form-control border-start-0 @error('first_name') is-invalid @enderror"
                                                placeholder="Jean" required>
                                            @error('first_name')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="last_name" class="form-label fw-semibold">
                                            Nom <span class="text-danger">*</span>
                                        </label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light border-end-0">
                                                <i class="fas fa-user text-muted"></i>
                                            </span>
                                            <input type="text" name="last_name" id="last_name"
                                                value="{{ old('last_name') }}"
                                                class="form-control border-start-0 @error('last_name') is-invalid @enderror"
                                                placeholder="Dupont" required>
                                            @error('last_name')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>

                                <!-- Date de naissance -->
                                <div class="mb-3">
                                    <label for="date_of_birth" class="form-label fw-semibold">
                                        Date de naissance <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light border-end-0">
                                            <i class="fas fa-calendar text-muted"></i>
                                        </span>
                                        <input type="date" name="date_of_birth" id="date_of_birth"
                                            value="{{ old('date_of_birth') }}"
                                            class="form-control border-start-0 @error('date_of_birth') is-invalid @enderror"
                                            required>
                                        @error('date_of_birth')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <small class="text-muted">Vous devez avoir au moins 17 ans</small>
                                </div>

                                <!-- Téléphone -->
                                <div class="mb-3">
                                    <label for="phone" class="form-label fw-semibold">
                                        Numéro de téléphone <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light border-end-0">
                                            <i class="fas fa-phone text-muted"></i>
                                        </span>
                                        <input type="tel" name="phone" id="phone"
                                            value="{{ old('phone') }}"
                                            class="form-control border-start-0 @error('phone') is-invalid @enderror"
                                            placeholder="0612345678 ou +33612345678" required>
                                        @error('phone')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <small class="text-muted">Format français ou international</small>
                                </div>

                                {{-- Pays et ville --}}
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="country" class="form-label fw-semibold">
                                            Pays <span class="text-danger">*</span>
                                        </label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light border-end-0">
                                                <i class="fas fa-globe-europe text-muted"></i>
                                            </span>
                                            <select name="country" id="country" autocomplete="country"
                                                class="form-select border-start-0 @error('country') is-invalid @enderror" required>
                                                @foreach (\App\Support\Countries::LIST as $code => $countryName)
                                                    <option value="{{ $code }}" @selected(old('country', \App\Support\Countries::DEFAULT) === $code)>{{ $countryName }}</option>
                                                @endforeach
                                            </select>
                                            @error('country')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="city" class="form-label fw-semibold">
                                            Ville <span class="text-danger">*</span>
                                        </label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light border-end-0">
                                                <i class="fas fa-map-marker-alt text-muted"></i>
                                            </span>
                                            <input type="text" name="city" id="city" maxlength="100" autocomplete="address-level2"
                                                value="{{ old('city') }}"
                                                class="form-control border-start-0 @error('city') is-invalid @enderror"
                                                placeholder="Ex : Lyon" required>
                                            @error('city')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- SECTION 3 : Profil utilisateur -->
                            <div class="mb-5">
                                <h5 class="fw-bold mb-3 pb-2 border-bottom text-primary">
                                    <i class="fas fa-address-card me-2"></i>Votre profil
                                </h5>

                                <!-- Profil utilisateur (Choix multiples) -->
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">
                                        Sélectionnez votre profil <span class="text-danger">*</span>
                                    </label>
                                    <small class="text-muted d-block mb-3">
                                        Sélectionnez une ou plusieurs options qui vous correspondent
                                    </small>

                                    <div class="card border-0 bg-light">
                                        <div class="card-body p-3">
                                            <div class="row g-2">
                                                <!-- Option 1 -->
                                                <div class="col-12">
                                                    <div class="form-check">
                                                        <input class="form-check-input bio-checkbox" type="checkbox"
                                                            name="bio_options[]" value="Entraîneur / Coach"
                                                            id="bio1" {{ in_array('Entraîneur / Coach', old('bio_options', [])) ? 'checked' : '' }}>
                                                        <label class="form-check-label" for="bio1">
                                                            Entraîneur / Coach
                                                        </label>
                                                    </div>
                                                </div>

                                                <!-- Option 2 -->
                                                <div class="col-12">
                                                    <div class="form-check">
                                                        <input class="form-check-input bio-checkbox" type="checkbox"
                                                            name="bio_options[]" value="Enseignant / Professeur"
                                                            id="bio2" {{ in_array('Enseignant / Professeur', old('bio_options', [])) ? 'checked' : '' }}>
                                                        <label class="form-check-label" for="bio2">
                                                            Enseignant / Professeur
                                                        </label>
                                                    </div>
                                                </div>

                                                <!-- Option 3 -->
                                                <div class="col-12">
                                                    <div class="form-check">
                                                        <input class="form-check-input bio-checkbox" type="checkbox"
                                                            name="bio_options[]" value="Triathlète"
                                                            id="bio3" {{ in_array('Triathlète', old('bio_options', [])) ? 'checked' : '' }}>
                                                        <label class="form-check-label" for="bio3">
                                                            Triathlète
                                                        </label>
                                                    </div>
                                                </div>

                                                <!-- Option 4 -->
                                                <div class="col-12">
                                                    <div class="form-check">
                                                        <input class="form-check-input bio-checkbox" type="checkbox"
                                                            name="bio_options[]" value="Nageur / Nageuse"
                                                            id="bio4" {{ in_array('Nageur / Nageuse', old('bio_options', [])) ? 'checked' : '' }}>
                                                        <label class="form-check-label" for="bio4">
                                                            Nageur / Nageuse
                                                        </label>
                                                    </div>
                                                </div>

                                                <!-- Option 11 : Autre -->
                                                <div class="col-12">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox"
                                                            name="bio_other_checkbox" value="1"
                                                            id="bio_other_checkbox"
                                                            {{ old('bio_other_text') ? 'checked' : '' }}>
                                                        <label class="form-check-label" for="bio_other_checkbox">
                                                            Autre (à préciser)
                                                        </label>
                                                    </div>
                                                </div>

                                                <!-- Champ texte "Autre" -->
                                                <div class="col-12" id="bio_other_container" style="display: none;">
                                                    <input type="text" name="bio_other_text" id="bio_other_text"
                                                        class="form-control mt-2"
                                                        placeholder="Précisez votre profil..."
                                                        maxlength="100"
                                                        value="{{ old('bio_other_text') }}">
                                                    <small class="text-muted">Maximum 100 caractères</small>
                                                </div>
                                            </div>

                                            @error('bio_options')
                                            <div class="text-danger mt-2 small">{{ $message }}</div>
                                            @enderror

                                            @error('bio_other_text')
                                            <div class="text-danger mt-2 small">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <small class="text-muted">
                                        <i class="fas fa-info-circle me-1"></i>
                                        Vous devez sélectionner au moins une option
                                    </small>
                                </div>

                                <!-- Champ caché pour stocker la bio finale -->
                                <input type="hidden" name="bio" id="bio_hidden">
                            </div>

                            <!-- SECTION 4 : Formule d'inscription (obligatoire) -->
                            <div class="mb-5">
                                <h5 class="fw-bold mb-3 pb-2 border-bottom text-primary">
                                    Choisissez votre formule d'inscription
                                </h5>

                                <label class="form-label fw-semibold">
                                    Formule <span class="text-danger">*</span>
                                </label>

                                <div class="card border-0 bg-light">
                                    <div class="card-body p-3">
                                        <div class="row g-2">
                                            @foreach(config('stripe.plans') as $planKey => $plan)
                                                <div class="col-md-4">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="radio" name="plan"
                                                            id="plan_{{ $planKey }}" value="{{ $planKey }}" required
                                                            {{ old('plan') === $planKey ? 'checked' : '' }}>
                                                        <label class="form-check-label" for="plan_{{ $planKey }}">
                                                            <strong>{{ $plan['duration_months'] }} mois</strong>
                                                            <span class="text-muted">— {{ number_format($plan['price'] / 100, 0, ',', ' ') }} €</span>
                                                        </label>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>

                                        @error('plan')
                                        <div class="text-danger mt-2 small">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <small class="text-muted">
                                    Le paiement se fait à l'étape suivante, sur la page des tarifs.
                                </small>
                            </div>

                            <!-- Conditions d'utilisation -->
                            <div class="mb-4">
                                <div class="form-check">
                                    <input type="checkbox" name="terms" id="terms"
                                        class="form-check-input" required>
                                    <label for="terms" class="form-check-label">
                                        J'accepte les <a href="{{ route('privacy') }}" target="_blank">conditions d'utilisation</a>
                                        et la <a href="{{ route('privacy') }}" target="_blank">politique de confidentialité</a>
                                        <span class="text-danger">*</span>
                                    </label>
                                </div>
                            </div>

                            <!-- Bouton d'inscription -->
                            <div class="d-grid mb-4">
                                <button type="submit" class="btn btn-success btn-lg">
                                    <i class="fas fa-user-plus me-2"></i>Créer mon compte
                                </button>
                            </div>

                            <!-- Lien de connexion -->
                            <div class="text-center">
                                <span class="text-muted">Déjà membre ?</span>
                                <a href="{{ route('login') }}" class="text-decoration-none fw-semibold">
                                    Se connecter
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>


<section class="py-5 text-center">
    <!-- Bandeau Prix -->
    <div class="alert alert-warning border-0 shadow-sm text-center">
        <div class="row align-items-center">
            <div class="col mx-auto">
                <p class="mb-3">
                    <strong>Pour les inscriptions premium de groupes, clubs ou centres de formation, veuillez <a href="{{ route('contact') }}">
                            Nous contacter <i class="fas fa-envelope me-2"></i> </a>.</strong>
                </p>
            </div>
        </div>
    </div>
    <div class="alert alert-success border-0 shadow-sm text-center">
        <div class="row align-items-center">
            <div class="col mx-auto">
                <p class="mb-3">
                    Si vous avez déjà participé à nos <strong>camps, stages, formations ou webinaires, </strong> veuillez valider votre compte sur la plateforme. Les liens d'accès vous ont été envoyés suite à votre inscription.
                </p>
            </div>
        </div>
    </div>
</section>







<!-- Script pour gérer le champ "Autre" et la bio -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Gestion du champ "Autre" pour la bio
        const bioOtherCheckbox = document.getElementById('bio_other_checkbox');
        const bioOtherContainer = document.getElementById('bio_other_container');
        const bioOtherText = document.getElementById('bio_other_text');

        if (bioOtherCheckbox) {
            bioOtherCheckbox.addEventListener('change', function() {
                if (this.checked) {
                    bioOtherContainer.style.display = 'block';
                    bioOtherText.setAttribute('required', 'required');
                } else {
                    bioOtherContainer.style.display = 'none';
                    bioOtherText.removeAttribute('required');
                    bioOtherText.value = '';
                }
            });

            // Initialiser l'affichage au chargement
            if (bioOtherCheckbox.checked) {
                bioOtherContainer.style.display = 'block';
                bioOtherText.setAttribute('required', 'required');
            }
        }

        // Avant la soumission du formulaire, construire la bio finale
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const selectedOptions = [];

            // Récupérer toutes les cases cochées
            document.querySelectorAll('.bio-checkbox:checked').forEach(checkbox => {
                selectedOptions.push(checkbox.value);
            });

            // Ajouter "Autre" si rempli
            if (bioOtherCheckbox.checked && bioOtherText.value.trim()) {
                selectedOptions.push('Autre : ' + bioOtherText.value.trim());
            }

            // Construire la chaîne finale et l'injecter dans le champ caché
            const bioFinal = selectedOptions.join(' | ');
            document.getElementById('bio_hidden').value = bioFinal;

            // Validation finale
            if (!bioFinal) {
                e.preventDefault();
                alert('Veuillez sélectionner au moins une option de profil.');
                return false;
            }
        });
    });
</script>
@endsection