<x-mail::message>
# Bonjour {{ $user->first_name ?: $user->name }},

@if ($daysLeft > 0)
Votre accès **Premium** à Nataswim se termine dans **{{ $daysLeft }} jour(s)**, le {{ $user->premium_until?->format('d/m/Y') }}.
@else
Votre accès **Premium** à Nataswim se termine **aujourd'hui**.
@endif

Pour continuer à planifier vos séances, suivre vos progrès et vos plans d'entraînement, et garder l'accès à tous les contenus, vous pouvez renouveler votre formule (3, 6 ou 12 mois, paiement unique).

<x-mail::button :url="route('payments.index')">
Renouveler mon accès
</x-mail::button>

Vos carnets, votre calendrier et vos séances restent enregistrés.

À bientôt dans l'eau,<br>
L'équipe Nataswim
</x-mail::message>
