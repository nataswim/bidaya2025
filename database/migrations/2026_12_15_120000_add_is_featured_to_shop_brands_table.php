<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Marques « à la une » choisies par l'admin (ajout d'une colonne, aucune donnée modifiée)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shop_brands', function (Blueprint $table) {
            $table->boolean('is_featured')->default(false)->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('shop_brands', function (Blueprint $table) {
            $table->dropColumn('is_featured');
        });
    }
};
