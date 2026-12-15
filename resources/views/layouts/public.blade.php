<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @php
        // Valeurs SEO communes : chaque page peut les remplacer avec @section(...)
        $seoAbsolute = fn ($path) => \Illuminate\Support\Str::startsWith($path, ['http://', 'https://']) ? $path : url($path);

        $seoTitle = trim($__env->yieldContent('title', 'Accueil')) . ' - ' . config('app.name');
        $seoDescription = trim($__env->yieldContent('meta_description', "Plateforme complète d'entraînement sportif avec programmes, exercices, outils de calcul et ressources pour tous niveaux"));

        $ogTitle = $__env->hasSection('og_title') ? trim($__env->yieldContent('og_title')) : $seoTitle;
        $ogDescription = $__env->hasSection('og_description') ? trim($__env->yieldContent('og_description')) : $seoDescription;
        $ogImage = $seoAbsolute(trim($__env->yieldContent('og_image', asset('assets/images/team/nataswim-application-banner-4.jpg'))));

        $twitterTitle = $__env->hasSection('twitter_title') ? trim($__env->yieldContent('twitter_title')) : $ogTitle;
        $twitterDescription = $__env->hasSection('twitter_description') ? trim($__env->yieldContent('twitter_description')) : $ogDescription;
        $twitterImage = $__env->hasSection('twitter_image') ? $seoAbsolute(trim($__env->yieldContent('twitter_image'))) : $ogImage;

        // Données structurées communes à tout le site (Organisation + Site web avec recherche)
        $seoSchema = [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'Organization',
                    '@id' => url('/') . '#organization',
                    'name' => config('app.name'),
                    'url' => url('/'),
                    'logo' => asset('assets/images/team/nataswim_app_logo_3.png'),
                    'sameAs' => \App\Support\SocialLinks::urls(),
                ],
                [
                    '@type' => 'WebSite',
                    '@id' => url('/') . '#website',
                    'url' => url('/'),
                    'name' => config('app.name'),
                    'inLanguage' => 'fr-FR',
                    'publisher' => ['@id' => url('/') . '#organization'],
                    'potentialAction' => [
                        '@type' => 'SearchAction',
                        'target' => [
                            '@type' => 'EntryPoint',
                            'urlTemplate' => route('search') . '?q={search_term_string}',
                        ],
                        'query-input' => 'required name=search_term_string',
                    ],
                ],
            ],
        ];
    @endphp

    {{-- Title --}}
    <title>{!! $seoTitle !!}</title>

    {{-- SEO Meta --}}
    <meta name="description" content="{!! $seoDescription !!}">
    <meta name="keywords" content="@yield('meta_keywords', 'entraînement sportif, natation, musculation, plans d\'entraînement, exercices, outils calcul, performance sportive')">
    @hasSection('robots')
    <meta name="robots" content="@yield('robots')">
    @endif

    {{-- Open Graph / Facebook Meta Tags --}}
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:site_name" content="{{ config('app.name') }}">
    <meta property="og:title" content="{!! $ogTitle !!}">
    <meta property="og:description" content="{!! $ogDescription !!}">
    <meta property="og:url" content="@yield('og_url', url()->current())">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:image:secure_url" content="{{ $ogImage }}">
    {{-- Taille annoncée seulement pour la bannière du site (les pages peuvent la changer ou l'omettre avec og_image_size = none) --}}
    @if (trim($__env->yieldContent('og_image_size', '')) !== 'none')
        <meta property="og:image:width" content="@yield('og_image_width', '1200')">
        <meta property="og:image:height" content="@yield('og_image_height', '630')">
    @endif
    <meta property="og:image:alt" content="{!! $__env->hasSection('og_image_alt') ? trim($__env->yieldContent('og_image_alt')) : $ogTitle !!}">
    <meta property="og:locale" content="fr_FR">
    <meta property="fb:pages" content="Sports.Ressources">

    {{-- Twitter Card Meta Tags --}}
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{!! $twitterTitle !!}">
    <meta name="twitter:description" content="{!! $twitterDescription !!}">
    <meta name="twitter:image" content="{{ $twitterImage }}">
    <meta name="twitter:image:alt" content="{!! $__env->hasSection('twitter_image_alt') ? trim($__env->yieldContent('twitter_image_alt')) : $twitterTitle !!}">

    {{-- Canonical URL --}}
    <link rel="canonical" href="@yield('canonical', url()->current())">

    {{-- Données structurées (JSON-LD) --}}
    <script type="application/ld+json">{!! json_encode($seoSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @stack('structured_data')

    {{-- Favicon --}}
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    @include('layouts.partials.pwa-head')
    
    {{-- Preconnect fonts --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    {{-- Styles --}}
    @vite(['resources/scss/app.scss', 'resources/css/icons.css', 'resources/js/app.js'])

    {{-- Palette Nataswim (variables --ns-*) ; thème Bootstrap sur la palette, sauf pages Outils (noir et jaune) --}}
    <link rel="stylesheet" href="{{ asset('css/palette.css') . '?v=' . filemtime(public_path('css/palette.css')) }}">
    @unless ($__env->hasSection('tool_page'))
        <link rel="stylesheet" href="{{ asset('css/theme-public.css') . '?v=' . filemtime(public_path('css/theme-public.css')) }}">
    @endunless
    
        {{-- CSS Social Share --}}
    <link rel="stylesheet" href="{{ asset('css/social-share.css') }}">
    {{-- Barre de navigation du bas (téléphone) --}}
    <link rel="stylesheet" href="{{ asset('css/bottom-nav.css') . '?v=' . filemtime(public_path('css/bottom-nav.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/footer.css') . '?v=' . filemtime(public_path('css/footer.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/hero.css') . '?v=' . filemtime(public_path('css/hero.css')) }}">

    @stack('styles')
    <!-- Google tag (gtag.js) -->
<script async src="https://www.googletagmanager.com/gtag/js?id=G-RDDF8VW92G"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());

  gtag('config', 'G-RDDF8VW92G');
</script>

<meta name="msvalidate.01" content="8D79868FFCAC25E19818E1971977FC3F" />


</head>
<body class="bg-light @yield('body_class')">
    {{-- Pages d'outils (layouts.tools) : fine barre à la place du menu du haut --}}
    @hasSection('tool_page')
        @include('layouts.partials.tools-bar')
    @else
        @include('layouts.partials.public-header')
    @endif
    
    {{-- Messages Flash --}}
    @if(session('success') || session('error') || session('warning'))
        <div class="container-fluid">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show mt-3" role="alert">
                    <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show mt-3" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if(session('warning'))
                <div class="alert alert-warning alert-dismissible fade show mt-3" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i>{{ session('warning') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
        </div>
    @endif
    
    <main>
        @yield('content')
    </main>
    
    {{-- Pages d'outils (layouts.tools) et annuaire (section « simple_footer ») : simple lien retour vers l'accueil --}}
    @if ($__env->hasSection('tool_page') || $__env->hasSection('simple_footer'))
        @include('layouts.partials.tools-footer')
    @else
        {{-- Bandeau des produits « À la une » qui défilent (pas sur les pages de la boutique) --}}
        @unless (request()->routeIs('shop.*'))
            @include('layouts.partials.shop-marquee')
        @endunless
        @include('layouts.partials.public-footer')
    @endif

    {{-- Barre de navigation du bas sur téléphone --}}
    @include('layouts.partials.public-bottom-nav')

    {{-- Bandeau « Installer l'application » (après 30 s sur le site) --}}
    @include('layouts.partials.pwa-install-banner')
    
    {{-- Scripts --}}
    {{-- Scripts : chargés par @vite dans <head> --}}
    {{-- Bandeau de partage social --}}
    @include('layouts.partials.social-share')
    
    {{-- JS Social Share --}}
    <script src="{{ asset('js/social-share.js') }}"></script>
    
    @stack('scripts')
</body>
</html>