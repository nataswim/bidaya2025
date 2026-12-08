<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Annuaire : lien proposé par un membre connecté (publié seulement après validation d'un admin)
 */
class ProposeDirectoryLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'directory_subcategory_id' => ['required', 'integer', Rule::exists('directory_subcategories', 'id')->where('is_active', true)],
            'title' => ['required', 'string', 'max:150'],
            'url' => ['required', 'url:http,https', 'max:500'],
            'description' => ['nullable', 'string', 'max:300'],
        ];
    }

    public function attributes(): array
    {
        return [
            'directory_subcategory_id' => 'sous-catégorie',
            'title' => 'titre',
            'url' => 'adresse',
        ];
    }
}
