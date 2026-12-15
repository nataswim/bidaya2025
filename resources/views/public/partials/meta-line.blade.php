{{--
    Ligne d'informations sans titres (articles, fiches, vidéos, séances) : une icône + la donnée.
    $items = [['icon' => 'fa-folder', 'label' => 'Catégorie', 'value' => '…'], …] ; valeurs vides ignorées.
    Le titre reste lu par les lecteurs d'écran et affiché au survol.
--}}
@php($metaItems = collect($items)->filter(fn ($item) => filled($item['value'] ?? null)))
@if ($metaItems->isNotEmpty())
    <ul class="ns-meta" aria-label="{{ $label ?? 'Informations' }}">
        @foreach ($metaItems as $item)
            <li title="{{ $item['label'] }}">
                <i class="fas {{ $item['icon'] }}" aria-hidden="true"></i>
                <span class="visually-hidden">{{ $item['label'] }} :</span>
                <span>{{ $item['value'] }}</span>
            </li>
        @endforeach
    </ul>
@endif
