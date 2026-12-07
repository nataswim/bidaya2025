@extends('layouts.admin')

@section('title', 'Tableau de bord')
@section('page-title', 'Tableau de bord')
@section('page-description', 'Gestion et aperçu de ' . config('app.name'))

@section('content')
    {{-- Chiffres clés --}}
    @foreach ($kpis as $groupe => $cartes)
        <section class="mb-4" aria-labelledby="kpi-{{ $loop->index }}">
            <h2 id="kpi-{{ $loop->index }}" class="adm-kpi-title">{{ $groupe }}</h2>
            <div class="row g-3">
                @foreach ($cartes as $kpi)
                    <div class="col-sm-6 col-xl-3">
                        <a href="{{ route($kpi['route']) }}" class="adm-kpi" style="--k: {{ $kpi['color'] }}">
                            <span class="adm-kpi-label">{{ $kpi['label'] }}</span>
                            <span class="adm-kpi-value">{{ is_int($kpi['value']) ? number_format($kpi['value'], 0, ',', ' ') : $kpi['value'] }}</span>
                            <span class="adm-kpi-line">{{ $kpi['line'] }}</span>
                        </a>
                    </div>
                @endforeach
            </div>
        </section>
    @endforeach

    {{-- Accès rapide par rubrique (mêmes entrées que le menu de gauche) --}}
    @foreach ($sections as $section)
        <section class="adm-section adm-section--{{ ($loop->index % 6) + 1 }}" aria-labelledby="rubrique-{{ $loop->index }}">
            <h2 id="rubrique-{{ $loop->index }}" class="adm-section-title">{{ $section['title'] }}</h2>
            <div class="row g-3">
                @foreach ($section['cards'] as $card)
                    <div class="col-sm-6 col-lg-4 col-xxl-3">
                        <div class="adm-card">
                            <a href="{{ $card['url'] }}" class="adm-card-title">
                                <i class="fas {{ $card['icon'] }} fa-fw" aria-hidden="true"></i>{{ $card['label'] }}
                            </a>
                            @if ($card['links'])
                                <ul class="adm-card-links">
                                    @foreach ($card['links'] as $link)
                                        <li><a href="{{ $link['url'] }}">{{ $link['label'] }}</a></li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endforeach
@endsection
