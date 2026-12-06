<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ajoute la date de fin d'accès premium.
 * Colonne vide (null) pour tous les utilisateurs existants : aucune donnée modifiée,
 * les premiums actuels gardent un accès sans date de fin.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('premium_until')->nullable()->after('role_id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['premium_until']);
            $table->dropColumn('premium_until');
        });
    }
};
