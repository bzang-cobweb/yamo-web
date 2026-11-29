<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les accords du membre (décision 2026-11-29-consentements) : la vérification de sa pièce d'identité, et la version des
 * conditions d'utilisation et de la politique de confidentialité acceptées à l'inscription, avec leur date.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('identity_consented_at')->nullable()->after('identified_at');
            $table->string('terms_version', 20)->nullable()->after('identity_consented_at');
            $table->timestamp('terms_accepted_at')->nullable()->after('terms_version');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['identity_consented_at', 'terms_version', 'terms_accepted_at']);
        });
    }
};
