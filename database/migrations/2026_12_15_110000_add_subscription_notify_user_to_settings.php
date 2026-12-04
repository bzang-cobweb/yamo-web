<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Le compte du back-office qui reçoit les messages des propriétaires au sujet de leurs abonnements (décision
 * 2026-12-04-compte-des-abonnements) ; vide : le premier super administrateur.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            $table->foreignId('subscription_notify_user_id')->nullable()->after('country_payment_instructions')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('subscription_notify_user_id');
        });
    }
};
