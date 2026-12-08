<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Annuaire de liens utiles : catégories → sous-catégories → liens.
 * Nouvelles tables uniquement (aucune donnée existante n'est modifiée).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('directory_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('slug', 170)->unique();
            $table->string('description', 300)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('directory_subcategories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('directory_category_id')->constrained('directory_categories')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('slug', 170);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['directory_category_id', 'slug']);
        });

        Schema::create('directory_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('directory_subcategory_id')->constrained('directory_subcategories')->cascadeOnDelete();
            $table->string('title', 150);
            $table->string('url', 500);
            $table->string('description', 300)->nullable();
            $table->string('icon_path')->nullable();                 // icône du site, stockée sur le disque « public »
            $table->unsignedTinyInteger('stars')->default(3);       // note de l'éditeur, de 1 à 5
            $table->unsignedInteger('clicks')->default(0);          // compteur de clics (visible dans l'admin)
            $table->string('status', 20)->default('published');     // published | pending (proposition d'un membre)
            $table->unsignedInteger('sort_order')->default(0);
            $table->foreignId('proposed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'directory_subcategory_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('directory_links');
        Schema::dropIfExists('directory_subcategories');
        Schema::dropIfExists('directory_categories');
    }
};
