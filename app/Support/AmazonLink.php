<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Liens Amazon : lecture du code produit (ASIN) dans un lien ou un code collé, et lien d'affiliation du site
 */
class AmazonLink
{
    /** Liens courts Amazon dont on suit la redirection (seulement ces adresses) */
    private const SHORT_HOSTS = ['amzn.to', 'amzn.eu', 'a.co', 'amzn.com'];

    /** Lien d'affiliation au format demandé (ex. https://www.amazon.fr/gp/product/B0B8YRG733?th=1&linkCode=ll1&tag=nataswim-21) */
    public static function affiliateUrl(string $asin): string
    {
        $host = config('services.amazon.marketplace', 'www.amazon.fr');

        return 'https://' . $host . '/gp/product/' . strtoupper($asin) . '?' . http_build_query([
            'th' => 1,
            'linkCode' => 'll1',
            'tag' => config('services.amazon.tag', 'nataswim-21'),
        ]);
    }

    /** Ajoute (ou remplace) le tag d'affiliation dans un lien amazon.* ; les autres liens ne changent pas */
    public static function withTag(string $url): string
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if (! preg_match('~(^|\.)amazon\.[a-z.]+$~', $host)) {
            return $url;
        }

        $fragment = parse_url($url, PHP_URL_FRAGMENT);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        $query['tag'] = config('services.amazon.tag', 'nataswim-21');
        $base = strtok(preg_replace('~#.*$~', '', $url), '?');

        return $base . '?' . http_build_query($query) . ($fragment ? '#' . $fragment : '');
    }

    /**
     * ASIN trouvé dans un lien Amazon (/dp/, /gp/product/, /gp/aw/d/, /product/, ?asin=), un lien court
     * (amzn.to, amzn.eu…) ou un code seul ; null si rien n'est reconnu
     */
    public static function extractAsin(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        // Code seul (10 caractères, lettres majuscules et chiffres)
        if (preg_match('~^[A-Z0-9]{10}$~i', $value)) {
            return strtoupper($value);
        }

        if ($asin = self::fromAmazonUrl($value)) {
            return $asin;
        }

        // Lien court : on suit les redirections, sans télécharger la page
        $host = strtolower((string) parse_url(self::withScheme($value), PHP_URL_HOST));
        if (in_array($host, self::SHORT_HOSTS, true)) {
            return self::fromAmazonUrl(self::resolveShortLink(self::withScheme($value)) ?? '');
        }

        return null;
    }

    private static function fromAmazonUrl(string $url): ?string
    {
        $host = strtolower((string) parse_url(self::withScheme($url), PHP_URL_HOST));
        if (! preg_match('~(^|\.)amazon\.[a-z.]+$~', $host)) {
            return null;
        }

        if (preg_match('~/(?:dp|gp/product|gp/aw/d|product|exec/obidos/asin|o/asin)/([A-Z0-9]{10})(?:[/?#]|$)~i', $url, $m)) {
            return strtoupper($m[1]);
        }

        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        $asin = $query['asin'] ?? $query['ASIN'] ?? null;

        return is_string($asin) && preg_match('~^[A-Z0-9]{10}$~i', $asin) ? strtoupper($asin) : null;
    }

    /** Adresse finale d'un lien court (5 redirections au plus) ; null en cas d'échec */
    private static function resolveShortLink(string $url): ?string
    {
        try {
            for ($i = 0; $i < 5; $i++) {
                $response = Http::timeout(8)->withOptions(['allow_redirects' => false])->head($url);
                $location = $response->header('Location');
                if (! $location) {
                    return $url;
                }
                $url = str_starts_with($location, '/') ? self::origin($url) . $location : $location;
                if (self::fromAmazonUrl($url)) {
                    return $url;
                }
            }
        } catch (Throwable) {
            return null;
        }

        return $url;
    }

    private static function origin(string $url): string
    {
        return parse_url($url, PHP_URL_SCHEME) . '://' . parse_url($url, PHP_URL_HOST);
    }

    private static function withScheme(string $value): string
    {
        return preg_match('~^https?://~i', $value) ? $value : 'https://' . $value;
    }
}
