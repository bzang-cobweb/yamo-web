<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les comptes de l'équipe prévenus, par pays (décision 2026-12-23-comptes-prevenus-par-pays) : deux listes de
 * `{country_id, user_id}` ; un pays sans ligne garde le compte par défaut (`subscription_notify_user_id`,
 * `partner_notify_user_id`).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            $table->json('country_subscription_notify_users')->nullable();
            $table->json('country_partner_notify_users')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            $table->dropColumn(['country_subscription_notify_users', 'country_partner_notify_users']);
        });
    }
};
