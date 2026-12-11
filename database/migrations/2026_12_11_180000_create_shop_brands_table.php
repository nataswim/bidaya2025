<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Boutique : marques (page, logo, description, liens, guide, FAQ) et produits « à la une ».
 * Ajout seulement : nouvelle table + 2 colonnes sur shop_products (vide / faux par défaut).
 * La colonne texte shop_products.brand est conservée.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_brands', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->string('logo_path', 255)->nullable();     // logo envoyé (disque public, boutique/marques/)
            $table->text('description')->nullable();
            $table->string('website_url', 500)->nullable();   // site officiel
            $table->string('amazon_url', 500)->nullable();    // boutique de la marque sur Amazon (tag ajouté à l'affichage)
            $table->text('guide')->nullable();
            $table->json('faq')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('shop_products', function (Blueprint $table) {
            // Marque supprimée : le produit garde son texte de marque, sans lien vers une page
            $table->foreignId('shop_brand_id')->nullable()->after('shop_subcategory_id')->constrained('shop_brands')->nullOnDelete();
            $table->boolean('is_featured')->default(false)->after('status');   // bandeau « À la une »
        });
    }

    public function down(): void
    {
        Schema::table('shop_products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('shop_brand_id');
            $table->dropColumn('is_featured');
        });
        Schema::dropIfExists('shop_brands');
    }
};
