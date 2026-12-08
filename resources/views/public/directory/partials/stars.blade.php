{{-- Note de 1 à 5 étoiles. Paramètre : $stars --}}
<span class="dir-stars" role="img" aria-label="Note : {{ $stars }} sur 5" title="{{ $stars }}/5">@for ($i = 1; $i <= 5; $i++)<span class="{{ $i <= $stars ? 'on' : 'off' }}" aria-hidden="true">★</span>@endfor</span>
