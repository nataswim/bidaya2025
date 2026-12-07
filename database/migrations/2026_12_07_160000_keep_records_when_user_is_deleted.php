<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lot 38 : un compte supprimé est réellement effacé de la table users.
 * Les paiements, médias et ebooks qui lui étaient liés sont CONSERVÉS, détachés du compte
 * (lien mis à NULL au lieu d'être supprimés en cascade). Aucune donnée n'est modifiée par cette migration :
 * seules les règles des clés étrangères changent.
 */
return new class extends Migration
{
    /** [table, colonne, rendre la colonne facultative] */
    private const LINKS = [
        ['payments', 'user_id', true],
        ['payments', 'processed_by', false],
        ['media', 'uploaded_by', true],
        ['ebook_files', 'uploaded_by', true],
    ];

    public function up(): void
    {
        foreach (self::LINKS as [$table, $column, $makeNullable]) {
            Schema::table($table, function (Blueprint $t) use ($column, $makeNullable) {
                $t->dropForeign([$column]);
                if ($makeNullable) {
                    $t->unsignedBigInteger($column)->nullable()->change();
                }
                $t->foreign($column)->references('id')->on('users')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Retour aux règles d'origine (impossible si des lignes ont déjà été détachées : colonnes laissées facultatives)
        foreach (self::LINKS as [$table, $column]) {
            Schema::table($table, function (Blueprint $t) use ($table, $column) {
                $t->dropForeign([$column]);
                $foreign = $t->foreign($column)->references('id')->on('users');
                $table === 'payments' && $column === 'processed_by' ? $foreign->restrictOnDelete() : $foreign->cascadeOnDelete();
            });
        }
    }
};
