<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProposeDirectoryLinkRequest;
use App\Models\DirectoryCategory;
use App\Models\DirectoryLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Annuaire de liens utiles (site public, ouvert à tous).
 * Proposer un lien : membres connectés seulement ; un visiteur est envoyé vers l'inscription.
 */
class DirectoryController extends Controller
{
    /** Liste des catégories avec leurs sous-catégories et le nombre de liens publiés */
    public function index(): View
    {
        $categories = DirectoryCategory::active()->ordered()
            ->with(['subcategories' => fn ($q) => $q->active()->withCount(['links' => fn ($l) => $l->published()])])
            ->get()
            ->each(fn ($c) => $c->links_total = $c->subcategories->sum('links_count'));

        return view('public.directory.index', compact('categories'));
    }

    /** Une catégorie : ses sous-catégories et leurs liens (les mieux notés d'abord) */
    public function category(DirectoryCategory $category): View
    {
        abort_unless($category->is_active, 404);

        $category->load(['subcategories' => fn ($q) => $q->active()->with(['links' => fn ($l) => $l->published()
            ->orderByDesc('stars')->orderBy('sort_order')->orderBy('title')])]);

        $others = DirectoryCategory::active()->ordered()->where('id', '!=', $category->id)->get(['name', 'slug']);

        return view('public.directory.category', compact('category', 'others'));
    }

    /** Clic sur un lien : compteur +1 puis redirection vers le site (seulement vers l'adresse enregistrée) */
    public function go(DirectoryLink $link): RedirectResponse
    {
        abort_unless($link->isPublished(), 404);

        $link->increment('clicks');

        return redirect()->away($link->url);
    }

    /** Formulaire « Proposer un lien » */
    public function create(): View|RedirectResponse
    {
        if (! auth()->check()) {
            return redirect()->route('register');
        }

        $categories = $this->categoriesForSelect();

        return view('public.directory.propose', compact('categories'));
    }

    public function store(ProposeDirectoryLinkRequest $request): RedirectResponse
    {
        DirectoryLink::create($request->validated() + [
            'status' => DirectoryLink::PENDING,
            'stars' => 3,
            'proposed_by' => $request->user()->id,
        ]);

        return redirect()->route('directory.index')
            ->with('success', 'Merci ! Votre lien sera vérifié par l\'équipe avant d\'être publié.');
    }

    private function categoriesForSelect()
    {
        return DirectoryCategory::active()->ordered()
            ->with(['subcategories' => fn ($q) => $q->active()])
            ->get()
            ->filter(fn ($c) => $c->subcategories->isNotEmpty());
    }
}
