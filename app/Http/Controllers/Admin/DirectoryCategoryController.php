<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DirectoryCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin → Annuaire → Catégories (réservé aux administrateurs)
 */
class DirectoryCategoryController extends Controller
{
    private function checkAdminAccess(): void
    {
        abort_unless(auth()->user()?->hasRole('admin'), 403, 'Accès réservé aux administrateurs');
    }

    public function index(): View
    {
        $this->checkAdminAccess();

        $categories = DirectoryCategory::ordered()->withCount(['subcategories', 'links'])->get();

        return view('admin.directory.categories.index', compact('categories'));
    }

    public function create(): View
    {
        $this->checkAdminAccess();

        return view('admin.directory.categories.form', ['category' => new DirectoryCategory(['is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->checkAdminAccess();

        DirectoryCategory::create($this->validated($request));

        return redirect()->route('admin.directory-categories.index')->with('success', 'Catégorie créée.');
    }

    public function edit(DirectoryCategory $directoryCategory): View
    {
        $this->checkAdminAccess();

        return view('admin.directory.categories.form', ['category' => $directoryCategory]);
    }

    public function update(Request $request, DirectoryCategory $directoryCategory): RedirectResponse
    {
        $this->checkAdminAccess();

        $directoryCategory->update($this->validated($request, $directoryCategory));

        return redirect()->route('admin.directory-categories.index')->with('success', 'Catégorie modifiée.');
    }

    public function destroy(DirectoryCategory $directoryCategory): RedirectResponse
    {
        $this->checkAdminAccess();

        $directoryCategory->delete(); // supprime aussi ses sous-catégories et leurs liens (clés étrangères)

        return redirect()->route('admin.directory-categories.index')->with('success', 'Catégorie supprimée avec ses sous-catégories et ses liens.');
    }

    private function validated(Request $request, ?DirectoryCategory $category = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:170', 'alpha_dash', Rule::unique('directory_categories', 'slug')->ignore($category)],
            'description' => ['nullable', 'string', 'max:300'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ], [], ['name' => 'nom', 'slug' => 'adresse (slug)']);

        $data['slug'] = ($data['slug'] ?? null) ?: $this->uniqueSlug($data['name'], $category);
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    private function uniqueSlug(string $name, ?DirectoryCategory $category): string
    {
        $base = Str::slug($name) ?: 'categorie';
        $slug = $base;
        for ($i = 2; DirectoryCategory::where('slug', $slug)->when($category, fn ($q) => $q->whereKeyNot($category->id))->exists(); $i++) {
            $slug = $base . '-' . $i;
        }

        return $slug;
    }
}
