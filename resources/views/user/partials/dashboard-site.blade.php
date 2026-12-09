{{-- Bloc du tableau de bord membre (voir user/dashboard.blade.php) : accès aux contenus du site, cartes blanches (la couleur de la rubrique reste sur l'icône) --}}
<section class="mb-4" aria-labelledby="mbr-site">
    <h2 id="mbr-site" class="h5 mb-3"><i class="fas fa-water text-primary me-2" aria-hidden="true"></i>Contenus du site</h2>
    <div class="row g-3">
        @foreach ([
            ['Accueil site', 'fa-house', 'home', 'Les nouveautés de Nataswim', '#e6f2f9', '#0173b4'],
            ['Articles dossiers', 'fa-newspaper', 'public.index', 'Natation, triathlon, santé', '#e7f1ff', '#0b5ed7'],
            ['Fiches techniques', 'fa-file-lines', 'public.fiches.index', 'Technique, éducatifs, pédagogie', '#e6f7ef', '#137a4b'],
            ['Vidéos', 'fa-circle-play', 'public.videos.index', 'Démonstrations et analyses', '#fdeaea', '#b02a37'],
            ['Séances & plans', 'fa-person-swimming', 'public.workouts.index', 'Séances prêtes à nager', '#e3f6f9', '#00737f'],
            ['Exercices musculation', 'fa-dumbbell', 'exercices.index', 'Préparation physique', '#f1ebfb', '#6a3fb5'],
            ['Documents & eBooks', 'fa-download', 'ebook.index', 'Guides et supports à télécharger', '#fff3dc', '#975500'],
            ['Outils & calculateurs', 'fa-calculator', 'tools.index', 'Allures, VNC, chrono, nutrition…', '#fdebf7', '#9c2276'],
        ] as [$label, $icon, $route, $text, $bg, $fg])
            @continue(! Route::has($route))
            <div class="col-6 col-lg-3">
                <a href="{{ route($route) }}" class="mbr-site-card" style="--c-bg: {{ $bg }}; --c-fg: {{ $fg }};">
                    <i class="fas {{ $icon }} fa-fw" aria-hidden="true"></i>
                    <span class="mbr-site-title">{{ $label }}</span>
                    <span class="mbr-site-text">{{ $text }}</span>
                </a>
            </div>
        @endforeach
    </div>
</section>
