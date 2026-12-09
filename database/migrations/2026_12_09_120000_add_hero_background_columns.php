<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Arrière-plan des bandeaux de titre (vidéo du serveur, YouTube ou couleur).
 * Ajout seulement : 3 colonnes vides sur les catégories / sous-catégories, et une table pour les 7 pages principales.
 * Aucune donnée existante n'est modifiée.
 */
return new class extends Migration
{
    /** Tables des catégories et sous-catégories des rubriques */
    private const TABLES = [
        'categories', 'fiches_categories', 'fiches_sous_categories', 'video_categories',
        'workout_sections', 'workout_categories', 'download_categories',
        'exercice_categories', 'exercice_sous_categories', 'catalogue_sections', 'catalogue_modules',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            if (! Schema::hasColumn($table, 'hero_video_type')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->string('hero_video_type', 10)->nullable();   // server | youtube | null (couleur)
                    $t->string('hero_video', 500)->nullable();       // chemin du fichier ou identifiant YouTube
                    $t->string('hero_color', 7)->nullable();         // couleur #rrggbb choisie dans l'admin
                });
            }
        }

        // Bandeaux des 7 pages principales des rubriques (une ligne par page, créée au premier enregistrement)
        if (! Schema::hasTable('page_heroes')) {
            Schema::create('page_heroes', function (Blueprint $t) {
                $t->id();
                $t->string('key', 30)->unique();
                $t->string('hero_video_type', 10)->nullable();
                $t->string('hero_video', 500)->nullable();
                $t->string('hero_color', 7)->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('page_heroes');

        foreach (self::TABLES as $table) {
            if (Schema::hasColumn($table, 'hero_video_type')) {
                Schema::table($table, fn (Blueprint $t) => $t->dropColumn(['hero_video_type', 'hero_video', 'hero_color']));
            }
        }
    }
};
