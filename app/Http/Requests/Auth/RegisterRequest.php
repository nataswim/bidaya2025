<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;

class RegisterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            // Étape 1 : Informations de compte
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],

            // Étape 2 : Informations personnelles
            'username' => ['required', 'string', 'max:60', 'unique:users,username', 'regex:/^[a-zA-Z0-9_-]+$/'],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'date_of_birth' => ['required', 'date', 'before:-17 years'],

            // Étape 3 : Coordonnées et profil
            'phone' => ['required', 'string', 'regex:/^(\+33|0)[1-9](\d{2}){4}$/'],
            'country' => ['required', 'string', Rule::in(\App\Support\Countries::codes())],
            'city' => ['required', 'string', 'min:2', 'max:100'],
            'bio' => ['required', 'string', 'max:500'], // Augmenté car plusieurs options peuvent être sélectionnées
            'bio_options' => ['nullable', 'array'], // Optionnel car géré via JavaScript
            'bio_other_text' => ['nullable', 'string', 'max:100'],

            // Étape 4 : Formule d'inscription (3, 6 ou 12 mois, voir config/stripe.php)
            'plan' => ['required', Rule::in(array_keys(config('stripe.plans')))],
        ];
    }

    public function messages(): array
    {
        return [
            'username.regex' => 'Le nom d\'utilisateur ne peut contenir que des lettres, chiffres, tirets et underscores.',
            'username.unique' => 'Ce nom d\'utilisateur est déjà utilisé.',
            'date_of_birth.before' => 'Vous devez avoir au moins 17 ans pour vous inscrire.',
            'phone.regex' => 'Le numéro de téléphone doit être au format français valide (ex: 0612345678 ou +33612345678).',
            'bio.required' => 'Veuillez sélectionner au moins une option de profil.',
            'plan.required' => 'Veuillez choisir une formule d\'inscription.',
            'plan.in' => 'La formule choisie n\'est pas valide.',
        ];
    }

    /**
     * Attributs personnalisés pour les messages
     */
    public function attributes(): array
    {
        return [
            'name' => 'nom complet',
            'email' => 'adresse email',
            'password' => 'mot de passe',
            'username' => 'nom d\'utilisateur',
            'first_name' => 'prénom',
            'last_name' => 'nom',
            'date_of_birth' => 'date de naissance',
            'phone' => 'téléphone',
            'country' => 'pays',
            'city' => 'ville',
            'bio' => 'biographie',
        ];
    }
}
