{{-- « Proposer un lien » : formulaire pour les membres connectés, inscription pour les visiteurs --}}
@auth
    <a href="{{ route('directory.create') }}" class="dir-propose"><i class="fas fa-plus" aria-hidden="true"></i>Proposer un lien</a>
@else
    <a href="{{ route('register') }}" class="dir-propose" title="Réservé aux membres : inscription gratuite">
        <i class="fas fa-plus" aria-hidden="true"></i>Proposer un lien <small>(inscription)</small>
    </a>
@endauth
