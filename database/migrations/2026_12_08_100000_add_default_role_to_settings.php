<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Le rôle donné aux nouveaux comptes inscrits depuis l'app (décision 2026-11-29-role-par-defaut) : vide, « membre ».
 * Le rôle supprimé, le réglage se vide.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->foreignId('default_role_id')->nullable()->after('minimum_age')->constrained('roles')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('default_role_id');
        });
    }
};
