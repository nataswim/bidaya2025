<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Boutique vitrine (produits Amazon en affiliation) : catégories → sous-catégories → produits.
 * Ajout seulement : 3 nouvelles tables, aucune table existante n'est modifiée.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('slug', 170)->unique();
            $table->string('description', 300)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('shop_subcategories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_category_id')->constrained('shop_categories')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('slug', 170);
            $table->string('description', 300)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['shop_category_id', 'slug']);
        });

        Schema::create('shop_products', function (Blueprint $table) {
            $table->id();
            // Catégorie supprimée : le produit reste, sans catégorie (non affiché sur le site)
            $table->foreignId('shop_category_id')->nullable()->constrained('shop_categories')->nullOnDelete();
            $table->foreignId('shop_subcategory_id')->nullable()->constrained('shop_subcategories')->nullOnDelete();
            $table->string('asin', 10)->unique();
            $table->string('title', 255);
            $table->string('slug', 190)->unique();
            $table->string('brand', 120)->nullable();
            $table->text('description')->nullable();
            $table->json('features')->nullable();          // points clés, un par ligne
            $table->string('image_url', 500)->nullable();  // image principale Amazon (lien)
            $table->string('image_path', 255)->nullable(); // photo personnelle (disque public), prioritaire
            $table->string('status', 10)->default('draft'); // published | draft
            $table->unsignedInteger('sort_order')->default(0);
            $table->unsignedInteger('clicks')->default(0);
            $table->timestamp('imported_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'shop_category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_products');
        Schema::dropIfExists('shop_subcategories');
        Schema::dropIfExists('shop_categories');
    }
};
