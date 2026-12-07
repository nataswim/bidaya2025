{{--
    Titre compact d'une page d'outil (noir et jaune).
    Paramètres : $title, $lead (facultatif)
--}}
<section class="tl-title">
    <div class="container">
        <h1 class="tl-title__h1">{{ $title }}</h1>
        @if (! empty($lead))
            <p class="tl-title__lead mb-0">{{ $lead }}</p>
        @endif
    </div>
</section>

<style>
    .tl-title { background: #000; color: #fff; padding: 1.1rem 0 1.2rem; border-bottom: 6px solid #FDE100; }
    .tl-title__h1 { font-size: clamp(1.4rem, 4vw, 2rem); font-weight: 700; margin: 0 0 .25rem; color: #FDE100 !important; }
    .tl-title__lead { color: #fff; opacity: .9; max-width: 60rem; }
</style>
