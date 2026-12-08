<?php

namespace App\Http\Requests;

use App\Models\DirectoryLink;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Admin → Annuaire : création / modification d'un lien (accès vérifié dans le contrôleur)
 */
class DirectoryLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'directory_subcategory_id' => ['required', 'integer', 'exists:directory_subcategories,id'],
            'title' => ['required', 'string', 'max:150'],
            'url' => ['required', 'url:http,https', 'max:500'],
            'description' => ['nullable', 'string', 'max:300'],
            'stars' => ['required', 'integer', 'between:1,5'],
            'status' => ['required', Rule::in([DirectoryLink::PUBLISHED, DirectoryLink::PENDING])],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'icon' => ['nullable', 'file', 'mimes:png,jpg,jpeg,gif,webp,ico', 'max:300'],
            'fetch_icon' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'directory_subcategory_id' => 'sous-catégorie',
            'title' => 'titre',
            'url' => 'adresse',
            'stars' => 'note',
            'icon' => 'icône',
        ];
    }
}
