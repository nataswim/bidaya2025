<x-mail::message>
# Bienvenue {{ $user->first_name ?: $user->name }} !

Votre compte Nataswim est créé. Voici comment bien démarrer :

- **Complétez votre profil** pour personnaliser votre espace ;
- **Créez un carnet** pour garder vos articles, fiches et séances préférés ;
- **Planifiez une séance** puis complétez-la pour suivre vos progrès (accès Premium).

<x-mail::button :url="route('user.dashboard')">
Ouvrir mon espace
</x-mail::button>

Besoin d'aide ? Le [guide d'utilisation]({{ route('guide') }}) explique chaque fonctionnalité.

À bientôt dans l'eau,<br>
L'équipe Nataswim
</x-mail::message>
