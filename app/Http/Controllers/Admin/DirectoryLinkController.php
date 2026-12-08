<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\DirectoryLinkRequest;
use App\Models\DirectoryCategory;
use App\Models\DirectoryLink;
use App\Services\DirectoryIconService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin → Annuaire → Liens (réservé aux administrateurs) :
 * liens publiés et propositions des membres à valider, note (étoiles), clics, icône du site.
 */
class DirectoryLinkController extends Controller
{
    public function __construct(private DirectoryIconService $icons)
    {
    }

    private function checkAdminAccess(): void
    {
        abort_unless(auth()->user()?->hasRole('admin'), 403, 'Accès réservé aux administrateurs');
    }

    public function index(Request $request): View
    {
        $this->checkAdminAccess();

        $status = in_array($request->input('status'), [DirectoryLink::PUBLISHED, DirectoryLink::PENDING], true) ? $request->input('status') : null;
        $categoryId = $request->integer('category') ?: null;
        $search = trim((string) $request->input('search'));
        $sort = $request->input('sort') === 'clicks' ? 'clicks' : 'order';

        $links = DirectoryLink::with(['subcategory.category', 'proposer'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($categoryId, fn ($q) => $q->whereHas('subcategory', fn ($s) => $s->where('directory_category_id', $categoryId)))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', "%{$search}%")
                ->orWhere('url', 'like', "%{$search}%")->orWhere('description', 'like', "%{$search}%")))
            ->when($sort === 'clicks', fn ($q) => $q->orderByDesc('clicks'), fn ($q) => $q->orderByDesc('status')->latest('id'))
            ->paginate(25)->withQueryString();

        return view('admin.directory.links.index', [
            'links' => $links,
            'categories' => DirectoryCategory::ordered()->get(['id', 'name']),
            'status' => $status,
            'categoryId' => $categoryId,
            'search' => $search,
            'sort' => $sort,
            'pendingCount' => DirectoryLink::pending()->count(),
            'totalClicks' => (int) DirectoryLink::sum('clicks'),
        ]);
    }

    public function create(): View
    {
        $this->checkAdminAccess();

        return view('admin.directory.links.form', [
            'link' => new DirectoryLink(['stars' => 3, 'status' => DirectoryLink::PUBLISHED]),
            'categories' => $this->categoriesForSelect(),
        ]);
    }

    public function store(DirectoryLinkRequest $request): RedirectResponse
    {
        $this->checkAdminAccess();

        $link = DirectoryLink::create($this->data($request));
        $this->handleIcon($request, $link, false);

        return redirect()->route('admin.directory-links.index')->with('success', 'Lien ajouté.' . $this->iconNote($link));
    }

    public function edit(DirectoryLink $directoryLink): View
    {
        $this->checkAdminAccess();

        return view('admin.directory.links.form', [
            'link' => $directoryLink->load('proposer'),
            'categories' => $this->categoriesForSelect(),
        ]);
    }

    public function update(DirectoryLinkRequest $request, DirectoryLink $directoryLink): RedirectResponse
    {
        $this->checkAdminAccess();

        $hostChanged = parse_url($directoryLink->url, PHP_URL_HOST) !== parse_url($request->input('url'), PHP_URL_HOST);
        $directoryLink->update($this->data($request));
        $this->handleIcon($request, $directoryLink, $hostChanged); // nouveau site : nouvelle icône

        return redirect()->route('admin.directory-links.index')->with('success', 'Lien modifié.' . $this->iconNote($directoryLink));
    }

    public function destroy(DirectoryLink $directoryLink): RedirectResponse
    {
        $this->checkAdminAccess();

        $this->icons->delete($directoryLink);
        $directoryLink->delete();

        return back()->with('success', 'Lien supprimé.');
    }

    /** Valider une proposition de membre : publication + récupération de l'icône */
    public function approve(DirectoryLink $directoryLink): RedirectResponse
    {
        $this->checkAdminAccess();

        $directoryLink->update(['status' => DirectoryLink::PUBLISHED]);
        if (! $directoryLink->icon_path) {
            $this->icons->fetch($directoryLink);
        }

        return back()->with('success', '« ' . $directoryLink->title . ' » est publié.');
    }

    /** Note rapide depuis la liste */
    public function stars(Request $request, DirectoryLink $directoryLink): RedirectResponse
    {
        $this->checkAdminAccess();

        $directoryLink->update($request->validate(['stars' => ['required', 'integer', 'between:1,5']]));

        return back()->with('success', 'Note de « ' . $directoryLink->title . ' » : ' . $directoryLink->stars . '/5.');
    }

    /** Recharger l'icône du site */
    public function refreshIcon(DirectoryLink $directoryLink): RedirectResponse
    {
        $this->checkAdminAccess();

        return $this->icons->fetch($directoryLink)
            ? back()->with('success', 'Icône mise à jour pour « ' . $directoryLink->title . ' ».')
            : back()->with('error', 'Icône introuvable pour « ' . $directoryLink->title . ' » : envoyez-la à la main depuis « Modifier ».');
    }

    private function data(DirectoryLinkRequest $request): array
    {
        $data = $request->safe()->except(['icon', 'fetch_icon']);
        $data['sort_order'] = $data['sort_order'] ?? 0;

        return $data;
    }

    /** Icône envoyée à la main, sinon récupération automatique (case cochée ou adresse changée de site) */
    private function handleIcon(DirectoryLinkRequest $request, DirectoryLink $link, bool $force): void
    {
        if ($request->hasFile('icon')) {
            $this->icons->storeUpload($link, $request->file('icon'));
        } elseif ($force || $request->boolean('fetch_icon')) {
            $this->icons->fetch($link);
        }
    }

    private function iconNote(DirectoryLink $link): string
    {
        return $link->fresh()->icon_path ? '' : ' Icône du site introuvable : l\'icône par défaut sera affichée.';
    }

    private function categoriesForSelect()
    {
        return DirectoryCategory::ordered()->with('subcategories')->get();
    }
}
