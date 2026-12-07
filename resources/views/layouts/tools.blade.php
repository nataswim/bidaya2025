{{--
    Gabarit des pages d'outils, de /outils et des catégories : le site public sans le menu du haut
    ni le pied de page. À la place : une fine barre (logo + « Tous les outils », layouts/partials/tools-bar)
    et un lien retour vers l'accueil (layouts/partials/tools-footer).
    Fond foncé #194148 et couleurs des pages Outils : public/css/outils.css
--}}
@extends('layouts.public')

@section('tool_page', '1')
@section('body_class', 'tl-dark-page')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/outils.css') . '?v=' . filemtime(public_path('css/outils.css')) }}">
@endpush
