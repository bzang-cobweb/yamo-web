<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Combien de jours une invitation à rejoindre un partenaire reste valable, réglé dans le back-office (décision
 * 2026-12-06-invitation-partenaire-duree-reglage). Vide : 14.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->unsignedSmallInteger('partner_invitation_days')->nullable()->after('partner_notify_user_id');
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn('partner_invitation_days');
        });
    }
};
