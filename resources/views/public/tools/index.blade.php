@extends('layouts.tools')

@section('title', 'Outils & Calculateurs Sportifs - Hassan EL HAOUAT')
@section('meta_description', 'Suite complete d\'outils et calculateurs pour optimiser votre sante, performance et entraînement sportif. Organises par categories specialisees, bases sur les recherches scientifiques 2024.')

@section('content')
<div class="tl-theme">


{{-- Section titre compacte (sans vidéo) ; la page ne liste que les catégories --}}
<section class="text-white nataswim-titre3 py-4">
    <div class="container-lg">
        <h1 class="h2 fw-bold mb-1">Outils & Calculateurs</h1>
        <p class="mb-0" style="opacity: .9;">Collection d'outils pour le sport et la santé basés sur les dernières recherches.</p>
    </div>
</section>


<!-- Navigation par Categories -->
<section class="py-5 bg-light">
    <div class="container">

        <!-- Categories d'outils -->
        <div class="row g-4 mb-5">
            
            <!-- 1. Sante & Composition Corporelle -->
            <div class="col-lg-6">
                <a href="{{ route('tools.category.health') }}" class="text-decoration-none">
                    <div class="card h-100 shadow-lg border-0 bg-white hover-lift category-card">
                        <div class="card-header bg-primary text-white">
                            <div class="d-flex align-items-center">
                                <div>
                                    <h4 class="mb-1">Sante & Composition Corporelle</h4>
                                    <p class="mb-0 opacity-75">4 outils disponibles</p>
                                </div>
                            </div>
                        </div>
                        <div class="card-body p-4">
                            <p class="card-text text-muted mb-3">
                                Analysez votre sante et composition corporelle avec precision scientifique : 
                                IMC, masse grasse, TDEE, indices de forme physique.
                            </p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-primary fw-bold">Decouvrir les outils →</span>
                                <div class="d-flex gap-1">
                                    <span class="badge bg-success">Essentiel</span>
                                    <span class="badge bg-primary">Avance</span>
                                    <span class="badge bg-warning">Pro</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </a>
            </div>

            <!-- 2. Nutrition & energie -->
            <div class="col-lg-6">
                <a href="{{ route('tools.category.nutrition') }}" class="text-decoration-none">
                    <div class="card h-100 shadow-lg border-0 bg-white hover-lift category-card">
                        <div class="card-header bg-primary text-white">
                            <div class="d-flex align-items-center">
                                <div>
                                    <h4 class="mb-1">Nutrition & energie</h4>
                                    <p class="mb-0 opacity-75">3 outils disponibles</p>
                                </div>
                            </div>
                        </div>
                        <div class="card-body p-4">
                            <p class="card-text text-muted mb-3">
                                Optimisez votre nutrition sportive : conversion calories-macros, 
                                besoins caloriques et hydratation personnalisee.
                            </p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-success fw-bold">Decouvrir les outils →</span>
                                <div class="d-flex gap-1">
                                    <span class="badge bg-success">Essentiel</span>
                                    <span class="badge bg-primary">Avance</span>
                                    <span class="badge bg-warning">Pro</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </a>
            </div>

            <!-- 3. Performance Cardiaque -->
            <div class="col-lg-6">
                <a href="{{ route('tools.category.cardiac') }}" class="text-decoration-none">
                    <div class="card h-100 shadow-lg border-0 bg-white hover-lift category-card">
                        <div class="card-header bg-primary text-white">
                            <div class="d-flex align-items-center">
                                <div>
                                    <h4 class="mb-1">Performance Cardiaque</h4>
                                    <p class="mb-0 opacity-75">2 outils disponibles</p>
                                </div>
                            </div>
                        </div>
                        <div class="card-body p-4">
                            <p class="card-text text-muted mb-3">
                                Optimisez votre entraînement cardio : zones d'entraînement scientifiques 
                                et coherence cardiaque pour la performance.
                            </p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-danger fw-bold">Decouvrir les outils →</span>
                                <div class="d-flex gap-1">
                                    <span class="badge bg-info">Bien-être</span>
                                    <span class="badge bg-warning">Pro</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </a>
            </div>

            <!-- 4. Sports Aquatiques & Natation -->
            <div class="col-lg-6">
                <a href="{{ route('tools.category.swimming') }}" class="text-decoration-none">
                    <div class="card h-100 shadow-lg border-0 bg-white hover-lift category-card">
                        <div class="card-header bg-primary text-white">
                            <div class="d-flex align-items-center">
                                <div>
                                    <h4 class="mb-1">Sports Aquatiques & Natation</h4>
                                    <p class="mb-0 opacity-75">9 outils disponibles</p>
                                </div>
                            </div>
                        </div>
                        <div class="card-body p-4">
                            <p class="card-text text-muted mb-3">
                                Suite complete natation : prediction performance, planification, 
                                VNC, efficacite technique, triathlon et chronometrage.
                            </p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-info fw-bold">Decouvrir les outils →</span>
                                <div class="d-flex gap-1">
                                    <span class="badge bg-success">Essentiel</span>
                                    <span class="badge bg-primary">Avance</span>
                                    <span class="badge bg-warning">Pro</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </a>
            </div>

            <!-- 5. Course A Pied & Endurance -->
            <div class="col-lg-6">
                <a href="{{ route('tools.category.running') }}" class="text-decoration-none">
                    <div class="card h-100 shadow-lg border-0 bg-white hover-lift category-card">
                        <div class="card-header bg-primary text-white">
                            <div class="d-flex align-items-center">
                                <div>
                                    <h4 class="mb-1">Course A Pied & Endurance</h4>
                                    <p class="mb-0 opacity-75">1 outil disponible</p>
                                </div>
                            </div>
                        </div>
                        <div class="card-body p-4">
                            <p class="card-text text-muted mb-3">
                                Planification intelligente course A pied : plans d'entraînement 
                                personnalises selon votre objectif et niveau.
                            </p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-warning fw-bold">Decouvrir les outils →</span>
                                <div class="d-flex gap-1">
                                    <span class="badge bg-primary">Avance</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </a>
            </div>

            <!-- 6. Force & Musculation -->
            <div class="col-lg-6">
                <a href="{{ route('tools.category.strength') }}" class="text-decoration-none">
                    <div class="card h-100 shadow-lg border-0 bg-white hover-lift category-card">
                        <div class="card-header bg-primary text-white">
                            <div class="d-flex align-items-center">
                                <div>
                                    <h4 class="mb-1">Force & Musculation</h4>
                                    <p class="mb-0 opacity-75">1 outil disponible</p>
                                </div>
                            </div>
                        </div>
                        <div class="card-body p-4">
                            <p class="card-text text-muted mb-3">
                                Calculs musculation precis : repetition maximale (1RM) 
                                et pourcentages d'entraînement pour optimiser vos charges.
                            </p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-dark fw-bold">Decouvrir les outils →</span>
                                <div class="d-flex gap-1">
                                    <span class="badge bg-primary">Avance</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </a>
            </div>

            <!-- 7. Outils Pratiques -->
            <div class="col-lg-6">
                <a href="{{ route('tools.category.practical') }}" class="text-decoration-none">
                    <div class="card h-100 shadow-lg border-0 bg-white hover-lift category-card">
                        <div class="card-header bg-primary text-white">
                            <div class="d-flex align-items-center">
                                <div>
                                    <h4 class="mb-1">Outils Pratiques</h4>
                                    <p class="mb-0 opacity-75">2 outils disponibles</p>
                                </div>
                            </div>
                        </div>
                        <div class="card-body p-4">
                            <p class="card-text text-muted mb-3">
                                Utilitaires d'entraînement : chronometrage professionnel 
                                multi-athletes et carte interactive pour planification parcours.
                            </p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-secondary fw-bold">Decouvrir les outils →</span>
                                <div class="d-flex gap-1">
                                    <span class="badge bg-secondary">Pratique</span>
                                    <span class="badge bg-warning">Pro</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </a>
            </div>

            <!-- 8. Outils en Developpement -->
            <div class="col-lg-6">
                <a href="{{ route('tools.category.development') }}" class="text-decoration-none">
                    <div class="card h-100 shadow-lg border-0 bg-white hover-lift category-card">
                        <div class="card-header bg-primary text-white">
                            <div class="d-flex align-items-center">
                                <div>
                                    <h4 class="mb-1">Outils en Developpement</h4>
                                    <p class="mb-0 opacity-75">40+ outils prevus</p>
                                </div>
                            </div>
                        </div>
                        <div class="card-body p-4">
                            <p class="card-text text-muted mb-3">
                                Aperçu des innovations A venir : biomecanique, recuperation avancee, 
                                nutrition specialisee, psychologie sportive et plus encore.
                            </p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-warning fw-bold">Decouvrir le roadmap →</span>
                                <div class="d-flex gap-1">
                                    <span class="badge bg-danger">Priorite 1</span>
                                    <span class="badge bg-warning">Priorite 2</span>
                                    <span class="badge bg-secondary">Priorite 3</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </a>
            </div>

            <!-- 9. Annuaire de liens -->
            <div class="col-12">
                <a href="{{ route('directory.index') }}" class="text-decoration-none">
                    <div class="card h-100 shadow-lg border-0 bg-white hover-lift category-card">
                        <div class="card-header bg-primary text-white">
                            <h4 class="mb-1">Annuaire de liens utiles</h4>
                            <p class="mb-0 opacity-75">Sites sélectionnés et notés par Nataswim</p>
                        </div>
                        <div class="card-body p-4">
                            <p class="card-text text-muted mb-3">
                                Technique de nage, entraînement, préparation physique, recherche, coaching, logiciels,
                                fédérations, médias et matériel : les meilleures adresses, classées par thème.
                            </p>
                            <span class="text-info fw-bold">Ouvrir l'annuaire →</span>
                        </div>
                    </div>
                </a>
            </div>

        </div>

    </div>
</section>


<!-- Call to Action -->
<section class="py-5 bg-danger text-white" >
    
    <div class="container text-center">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="alert alert-info border-0 bg-white mt-4 d-inline-block">
                    <small>
                        <strong>Avis medical :</strong> Ces outils ne remplacent pas l'avis d'un professionnel de sante. 
                        Consultez un medecin avant tout programme sportif intense.
                    </small>
                </div>
            </div>
        </div>
    </div>
</section>


<!-- Section Credit et Contact -->
<section class="py-5 nataswim-titre1 text-white">

    <div class="container">


        <div class="row align-items-center">
            <div class="col-lg-8">
                <h3 class="fw-bold mb-3">Sport Net Systèmes</h3>
                <div class="row g-4">
                    <div class="col-md-6">
                        <h6 class="text-info mb-2">Developpement & Expertise</h6>
                        <p class="mb-3">
                            Contenus et outils developpes par 
                            <span class="fw-bold" style="color: #FDE100;">Hassan EL HAOUAT 2013</span>
                        </p>
                        <p class="small text-light opacity-75">
                            Consulting et conseil en organisation, pédagogie et sciences du sport, physiologie de l'exercice
                            et développement d'outils d'aide à la performance sportive fondés sur les preuves (evidence-based).
                        </p>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-success mb-2">Collaboration & Amelioration</h6>
                        <p class="mb-3 small">
                            Si vous constatez une erreur dans nos calculateurs ou souhaitez suggerer 
                            de nouveaux outils, n'hesitez pas A nous contacter.
                        </p>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="{{ route('contact') }}" class="btn btn-outline-light btn-sm">
                                Nous Contacter
                            </a>
                            <a href="https://www.facebook.com/Elhaouat.Hassan" 
                               target="_blank" 
                               rel="noopener noreferrer" 
                               class="btn btn-outline-info btn-sm">
                                LinkedIn
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 text-center mt-4 mt-lg-0">
               <a href="https://www.instagram.com/med_hassan_el_haouat/" target="_blank" > <div class="bg-white bg-opacity-10 rounded-circle p-2 d-inline-flex align-items-center justify-content-center" 
                     style="width: 150px; height: 150px; overflow: hidden;">
                    <img src="{{ asset('assets/images/team/med_Hassan_EL_HAOUAT.png') }}" 
                         alt="Med H El Haouat - Expert en sciences du sport" 
                         class="w-100 h-100 rounded-circle"
                         style="object-fit: cover;">
                </div></a>
                <div class="mt-3">
                    <h6 class="text-warning mb-1">Evidence-Based</h6>
                    <small class="text-light opacity-75">Recherches integrees</small>
                </div>
            </div>
        </div>
    </div>
</section>


</div>
@endsection


@push('styles')
<style>
.hover-lift {
    transition: all 0.3s ease;
}

.hover-lift:hover {
    transform: translateY(-5px);
    box-shadow: 0 20px 40px rgba(0,0,0,0.15);
}

.category-card {
    transition: all 0.3s ease;
    border-left: 4px solid transparent;
}

.category-card:hover {
    border-left-color: var(--bs-primary);
}

.card {
    transition: all 0.3s ease;
}

.badge {
    font-size: 0.75rem;
}
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Animation d'entree pour les cards
    const cards = document.querySelectorAll('.category-card');
    
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, observerOptions);
    
    cards.forEach(card => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        card.style.transition = 'all 0.6s ease';
        observer.observe(card);
    });
});
</script>
@endpush