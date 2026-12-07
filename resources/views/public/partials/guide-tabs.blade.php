{{--
    Onglets reliant « Guide d'utilisation » et « L'application » + sommaire de la page.
    Paramètre : $toc = [['#ancre', 'Libellé'], …]
--}}
<nav class="gd-tabs" aria-label="Aide Nataswim">
    <div class="container-lg">
        <ul class="nav">
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('guide') ? 'active' : '' }}" href="{{ route('guide') }}"
                   @if (request()->routeIs('guide')) aria-current="page" @endif>
                    <i class="fas fa-book-open me-2" aria-hidden="true"></i>Guide d'utilisation
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('application') ? 'active' : '' }}" href="{{ route('application') }}"
                   @if (request()->routeIs('application')) aria-current="page" @endif>
                    <i class="fas fa-mobile-screen-button me-2" aria-hidden="true"></i>L'application
                </a>
            </li>
        </ul>
        @if (! empty($toc))
            <div class="gd-toc border-top" aria-label="Sommaire">
                @foreach ($toc as [$anchor, $label])
                    <a href="{{ $anchor }}">{{ $label }}</a>
                @endforeach
            </div>
        @endif
    </div>
</nav>
