{{-- Bloc du tableau de bord membre (voir user/dashboard.blade.php) : comparatif Visiteur / Premium, visiteurs seulement --}}
@php
    // [fonction, accès visiteur (true / false / texte), accès premium]
    $compareRows = [
        ['Outils et calculateurs', true, true],
        ['Dossiers, articles et fiches techniques', 'Limité à 20 % du contenu', 'Tous'],
        ['Vidéos', 'Limité à 20 % du contenu', 'Toutes'],
        ['Planification des séances', false, true],
        ['Mes progrès', false, true],
        ['Plans d\'entraînement', false, true],
        ['Carnets', false, true],
    ];
@endphp
<div class="mbr-compare p-3 p-md-4">
    <h2 class="h6 fw-bold mb-3">Visiteur ou Premium ?</h2>
    <div class="table-responsive">
        <table class="table mbr-compare-table align-middle mb-4">
            <caption class="visually-hidden">Ce que comprend le compte Visiteur et le compte Premium</caption>
            <thead>
                <tr>
                    <th scope="col">Fonction</th>
                    <th scope="col" class="text-center">Visiteur</th>
                    <th scope="col" class="text-center mbr-compare-premium">Premium</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($compareRows as [$label, $visitor, $premium])
                    <tr>
                        <th scope="row" class="fw-normal">{{ $label }}</th>
                        @foreach ([$visitor, $premium] as $i => $access)
                            <td class="text-center {{ $i === 1 ? 'mbr-compare-premium' : '' }}">
                                @if ($access === false)
                                    <span class="mbr-no" aria-hidden="true">✗</span><span class="visually-hidden">Non</span>
                                @else
                                    <span class="mbr-yes" aria-hidden="true">✓</span><span class="visually-hidden">Oui</span>
                                    @if (is_string($access))
                                        <small class="d-block text-muted">{{ $access }}</small>
                                    @endif
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="text-center">
        {{-- Bouton rouge : couleur fixée par la classe mbr-btn-premium (le thème modifie les couleurs des boutons Bootstrap) --}}
        <a href="{{ route('payments.index') }}" class="btn btn-lg fw-semibold px-4 mbr-btn-premium">
            <i class="fas fa-crown me-2" aria-hidden="true"></i>Passer Premium
        </a>
        <small class="d-block text-muted mt-2">3, 6 ou 12 mois · paiement unique, sans abonnement</small>
    </div>
</div>
