<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DirectoryCategory;
use App\Models\DirectorySubcategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Admin → Annuaire → Sous-catégories (réservé aux administrateurs)
 */
class DirectorySubcategoryController extends Controller
{
    private function checkAdminAccess(): void
    {
        abort_unless(auth()->user()?->hasRole('admin'), 403, 'Accès réservé aux administrateurs');
    }

    public function index(Request $request): View
    {
        $this->checkAdminAccess();

        $categories = DirectoryCategory::ordered()->get(['id', 'name']);
        $categoryId = $request->integer('category') ?: null;

        $subcategories = DirectorySubcategory::with('category')->withCount('links')
            ->when($categoryId, fn ($q) => $q->where('directory_category_id', $categoryId))
            ->join('directory_categories', 'directory_categories.id', '=', 'directory_subcategories.directory_category_id')
            ->orderBy('directory_categories.sort_order')->orderBy('directory_categories.name')
            ->orderBy('directory_subcategories.sort_order')->orderBy('directory_subcategories.name')
            ->select('directory_subcategories.*')
            ->get();

        return view('admin.directory.subcategories.index', compact('subcategories', 'categories', 'categoryId'));
    }

    public function create(Request $request): View
    {
        $this->checkAdminAccess();

        return view('admin.directory.subcategories.form', [
            'subcategory' => new DirectorySubcategory(['is_active' => true, 'directory_category_id' => $request->integer('category') ?: null]),
            'categories' => DirectoryCategory::ordered()->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->checkAdminAccess();

        DirectorySubcategory::create($this->validated($request));

        return redirect()->route('admin.directory-subcategories.index')->with('success', 'Sous-catégorie créée.');
    }

    public function edit(DirectorySubcategory $directorySubcategory): View
    {
        $this->checkAdminAccess();

        return view('admin.directory.subcategories.form', [
            'subcategory' => $directorySubcategory,
            'categories' => DirectoryCategory::ordered()->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, DirectorySubcategory $directorySubcategory): RedirectResponse
    {
        $this->checkAdminAccess();

        $directorySubcategory->update($this->validated($request, $directorySubcategory));

        return redirect()->route('admin.directory-subcategories.index')->with('success', 'Sous-catégorie modifiée.');
    }

    public function destroy(DirectorySubcategory $directorySubcategory): RedirectResponse
    {
        $this->checkAdminAccess();

        $directorySubcategory->delete(); // supprime aussi ses liens (clé étrangère)

        return redirect()->route('admin.directory-subcategories.index')->with('success', 'Sous-catégorie supprimée avec ses liens.');
    }

    private function validated(Request $request, ?DirectorySubcategory $subcategory = null): array
    {
        $data = $request->validate([
            'directory_category_id' => ['required', 'integer', 'exists:directory_categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ], [], ['directory_category_id' => 'catégorie', 'name' => 'nom']);

        // Adresse unique dans la catégorie
        $base = Str::slug($data['name']) ?: 'sous-categorie';
        $slug = $base;
        for ($i = 2; DirectorySubcategory::where('directory_category_id', $data['directory_category_id'])->where('slug', $slug)
            ->when($subcategory, fn ($q) => $q->whereKeyNot($subcategory->id))->exists(); $i++) {
            $slug = $base . '-' . $i;
        }

        $data['slug'] = $slug;
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
