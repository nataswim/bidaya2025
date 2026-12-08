<?php

namespace App\Support;

/**
 * Réseaux sociaux de Nataswim : utilisés par le pied de page et les données structurées (sameAs).
 */
class SocialLinks
{
    /** [nom, adresse, icône Font Awesome (marques)] */
    public const ALL = [
        ['Facebook', 'https://www.facebook.com/Sports.Ressources/', 'fa-facebook-f'],
        ['Instagram', 'https://www.instagram.com/med_hassan_el_haouat/', 'fa-instagram'],
        ['YouTube', 'https://www.youtube.com/@stevemarshvedravokivish2069', 'fa-youtube'],
    ];

    public static function urls(): array
    {
        return array_column(self::ALL, 1);
    }
}
