<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Notifications de l'application (lot 36) : migration uniquement additive.
 *  - push_subscriptions : appareils abonnés (connectés ou non)
 *  - app_messages       : messages envoyés (historique + cloche de l'espace membre)
 *  - app_message_user   : destinataires d'un message envoyé à des membres choisis
 *  - users.messages_read_at : date de dernière lecture des messages
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('endpoint');
            $table->char('endpoint_hash', 64)->unique();
            $table->string('public_key');
            $table->string('auth_token');
            $table->string('content_encoding', 20)->default('aes128gcm');
            $table->string('user_agent')->nullable();
            $table->timestamps();
        });

        Schema::create('app_messages', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120);
            $table->string('body', 500);
            $table->string('url', 500)->nullable();
            $table->string('audience', 20)->default('all');   // all | members
            $table->string('kind', 20)->default('manual');    // manual | article | premium
            $table->nullableMorphs('subject');                 // ex. l'article annoncé
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('push_sent')->default(0);
            $table->unsignedInteger('push_failed')->default(0);
            $table->timestamps();

            $table->index(['audience', 'created_at']);
        });

        Schema::create('app_message_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('app_message_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unique(['app_message_id', 'user_id']);
        });

        if (!Schema::hasColumn('users', 'messages_read_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->timestamp('messages_read_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('app_message_user');
        Schema::dropIfExists('app_messages');
        Schema::dropIfExists('push_subscriptions');

        if (Schema::hasColumn('users', 'messages_read_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('messages_read_at');
            });
        }
    }
};
