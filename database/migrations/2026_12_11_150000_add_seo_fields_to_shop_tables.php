<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Boutique, référencement (lot 66) : avis Nataswim sur les produits, guide d'achat et FAQ sur les catégories.
 * Ajout seulement : colonnes vides, aucune donnée existante n'est modifiée.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shop_products', function (Blueprint $table) {
            $table->unsignedTinyInteger('rating')->nullable();  // note de l'avis Nataswim, 1 à 5
            $table->json('pros')->nullable();                   // points forts, un par ligne
            $table->json('cons')->nullable();                   // points faibles, un par ligne
        });

        Schema::table('shop_categories', function (Blueprint $table) {
            $table->text('guide')->nullable();                  // guide d'achat (texte long)
            $table->json('faq')->nullable();                    // [{q, a}, …]
        });
    }

    public function down(): void
    {
        Schema::table('shop_products', fn (Blueprint $table) => $table->dropColumn(['rating', 'pros', 'cons']));
        Schema::table('shop_categories', fn (Blueprint $table) => $table->dropColumn(['guide', 'faq']));
    }
};
