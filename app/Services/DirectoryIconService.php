<?php

namespace App\Services;

use App\Models\DirectoryLink;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Icône du site d'un lien de l'annuaire.
 * Récupérée une seule fois (à l'enregistrement par un admin ou à l'import) puis stockée chez nous :
 * les visiteurs ne contactent jamais le site ciblé ni un service tiers pour l'afficher.
 */
class DirectoryIconService
{
    public const DIRECTORY = 'annuaire/icones';

    private const MAX_BYTES = 300 * 1024;

    /** Types d'image acceptés (le SVG est exclu : il pourrait contenir du script) */
    private const EXTENSIONS = [
        'image/png' => 'png',
        'image/x-icon' => 'ico',
        'image/vnd.microsoft.icon' => 'ico',
        'image/gif' => 'gif',
        'image/jpeg' => 'jpg',
        'image/webp' => 'webp',
    ];

    /**
     * Va chercher l'icône du site et l'enregistre pour ce lien. Renvoie true si une icône a été trouvée.
     */
    public function fetch(DirectoryLink $link): bool
    {
        $base = $this->baseUrl($link->url);
        if (! $base) {
            return false;
        }

        foreach ($this->candidates($link->url, $base) as $iconUrl) {
            if ($this->download($link, $iconUrl)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Icône envoyée à la main depuis l'admin.
     */
    public function storeUpload(DirectoryLink $link, UploadedFile $file): void
    {
        $this->delete($link);

        $path = $file->storeAs(self::DIRECTORY, $link->id . '-' . time() . '.' . strtolower($file->getClientOriginalExtension()), 'public');
        $link->forceFill(['icon_path' => $path])->save();
    }

    public function delete(DirectoryLink $link): void
    {
        if ($link->icon_path) {
            Storage::disk('public')->delete($link->icon_path);
        }
    }

    /** Adresses possibles de l'icône : celles déclarées dans la page (apple-touch-icon d'abord), puis /favicon.ico */
    private function candidates(string $pageUrl, string $base): array
    {
        $found = [];

        try {
            $response = $this->http()->get($pageUrl);

            if ($response->successful()) {
                $html = substr($response->body(), 0, 200_000); // l'en-tête de la page suffit
                preg_match_all('/<link\b[^>]*>/i', $html, $tags);

                foreach ($tags[0] as $tag) {
                    if (! preg_match('/\brel\s*=\s*["\']([^"\']+)["\']/i', $tag, $rel) || ! str_contains(strtolower($rel[1]), 'icon')) {
                        continue;
                    }
                    if (! preg_match('/\bhref\s*=\s*["\']([^"\']+)["\']/i', $tag, $href)) {
                        continue;
                    }
                    $url = $this->absolute(html_entity_decode($href[1]), (string) $response->effectiveUri() ?: $pageUrl);
                    if ($url && ! str_ends_with(strtolower(parse_url($url, PHP_URL_PATH) ?? ''), '.svg')) {
                        // apple-touch-icon (plus grande, plus nette) en premier
                        if (str_contains(strtolower($rel[1]), 'apple')) {
                            array_unshift($found, $url);
                        } else {
                            $found[] = $url;
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::info('Annuaire : page inaccessible pour l\'icône', ['url' => $pageUrl, 'error' => $e->getMessage()]);
        }

        $found[] = $base . '/favicon.ico';

        return array_values(array_unique($found));
    }

    private function download(DirectoryLink $link, string $iconUrl): bool
    {
        try {
            $response = $this->http()->get($iconUrl);
        } catch (\Throwable $e) {
            return false;
        }

        $body = $response->body();
        $type = strtolower(trim(explode(';', (string) $response->header('Content-Type'))[0]));

        if (! $response->successful() || $body === '' || strlen($body) > self::MAX_BYTES) {
            return false;
        }

        // Type réel du fichier (certains serveurs envoient un mauvais Content-Type)
        $info = @getimagesizefromstring($body);
        $ext = $info ? (self::EXTENSIONS[$info['mime']] ?? null) : null;
        if (! $ext && str_starts_with($body, "\x00\x00\x01\x00")) {
            $ext = 'ico';                                    // en-tête d'un fichier .ico
        }
        if (! $ext || ($type !== '' && str_contains($type, 'svg'))) {
            return false;
        }

        $this->delete($link);
        $path = self::DIRECTORY . '/' . $link->id . '-' . time() . '.' . $ext;
        Storage::disk('public')->put($path, $body);
        $link->forceFill(['icon_path' => $path])->save();

        return true;
    }

    private function http()
    {
        return Http::timeout(6)->connectTimeout(4)
            ->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; NataswimAnnuaire/1.0; +https://nataswim.fr)'])
            ->withOptions(['allow_redirects' => ['max' => 4, 'protocols' => ['http', 'https']]]);
    }

    /** « https://exemple.fr » à partir de l'URL du lien (http/https seulement) */
    private function baseUrl(string $url): ?string
    {
        $parts = parse_url($url);
        if (! isset($parts['scheme'], $parts['host']) || ! in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
            return null;
        }

        return strtolower($parts['scheme']) . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
    }

    /** Adresse absolue d'un href relatif */
    private function absolute(string $href, string $pageUrl): ?string
    {
        if (preg_match('#^https?://#i', $href)) {
            return $href;
        }
        if (str_starts_with($href, '//')) {
            return (parse_url($pageUrl, PHP_URL_SCHEME) ?: 'https') . ':' . $href;
        }
        $base = $this->baseUrl($pageUrl);
        if (! $base || str_starts_with($href, 'data:')) {
            return null;
        }
        if (str_starts_with($href, '/')) {
            return $base . $href;
        }
        $path = parse_url($pageUrl, PHP_URL_PATH) ?? '/';
        $dir = substr($path, 0, strrpos($path, '/') + 1) ?: '/';

        return $base . $dir . $href;
    }
}
