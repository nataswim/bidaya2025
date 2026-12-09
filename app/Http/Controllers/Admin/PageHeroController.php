<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PageHero;
use App\Support\HeroBackground;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Administration → Bandeaux des rubriques : vidéo (serveur / YouTube) ou couleur des 7 pages principales
 */
class PageHeroController extends Controller
{
    public function index(): View
    {
        $this->checkAdminAccess();

        $heroes = PageHero::whereIn('key', array_keys(HeroBackground::PAGES))->get()->keyBy('key');

        return view('admin.page-heroes.index', [
            'pages' => collect(HeroBackground::PAGES)->map(fn ($page, $key) => [
                'key' => $key,
                'label' => $page[0],
                'rubric' => $page[1],
                'default' => $page[2],
                'route' => $page[3],
                'hero' => $heroes->get($key),
            ]),
        ]);
    }

    public function edit(string $key): View
    {
        $this->checkAdminAccess();
        abort_unless(isset(HeroBackground::PAGES[$key]), 404);

        return view('admin.page-heroes.edit', [
            'key' => $key,
            'page' => HeroBackground::PAGES[$key],
            'hero' => PageHero::for($key),
        ]);
    }

    public function update(Request $request, string $key): RedirectResponse
    {
        $this->checkAdminAccess();
        abort_unless(isset(HeroBackground::PAGES[$key]), 404);

        $hero = PageHero::for($key);
        $data = HeroBackground::validate($request);
        HeroBackground::apply($hero, $data, $request);

        return redirect()->route('admin.page-heroes.index')
            ->with('success', 'Bandeau « ' . HeroBackground::PAGES[$key][0] . ' » enregistré.');
    }

    private function checkAdminAccess(): void
    {
        if (! auth()->user()?->hasRole('admin')) {
            abort(403, 'Accès réservé aux administrateurs');
        }
    }
}
