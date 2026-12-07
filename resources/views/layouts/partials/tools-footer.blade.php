{{-- Bas des pages d'outils (noir et jaune) : lien retour vers la page d'accueil --}}
<footer class="tl-footer">
    <div class="container-lg text-center">
        <a href="{{ route('home') }}" class="tl-footer__home">&larr; Retour à l'accueil</a>
    </div>
</footer>

{{-- Styles écrits ici : un @push('styles') depuis le <body> ne serait jamais affiché --}}
<style>
    .tl-footer { background: #000; border-top: 4px solid #FDE100; padding: 1.25rem 0 1.5rem; margin-top: 2rem; }
    .tl-footer__home {
        display: inline-block; background: #FDE100; color: #000; font-weight: 700;
        padding: .6rem 1.4rem; border-radius: 999px; text-decoration: none;
    }
    .tl-footer__home:hover, .tl-footer__home:focus { background: #fff; color: #000; }
    /* Place pour la barre du bas sur téléphone */
    @media (max-width: 767.98px) { .tl-footer { padding-bottom: 5.5rem; } }
</style>
