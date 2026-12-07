{{--
    Titre compact d'une page d'outil.
    Paramètres : $title, $lead (facultatif), $icon (classe Font Awesome, facultatif)
--}}
<section class="tl-title">
    <div class="container">
        <h1 class="tl-title__h1">
            @isset($icon)<i class="fas {{ $icon }} me-2" aria-hidden="true"></i>@endisset{{ $title }}
        </h1>
        @if (! empty($lead))
            <p class="tl-title__lead mb-0">{{ $lead }}</p>
        @endif
    </div>
</section>

<style>
    .tl-title { background: #00acc0; color: #fff; padding: 1.1rem 0 1.2rem; }
    .tl-title__h1 { font-size: clamp(1.4rem, 4vw, 2rem); font-weight: 700; margin: 0 0 .25rem; }
    .tl-title__lead { opacity: .92; max-width: 60rem; }
</style>
