<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * La période d'affichage posée à la publication (décision 2026-12-03-periode-a-la-publication) : plus de réglage
 * « Appliquer le paiement pour les propriétaires » ; à sa place, la durée de la période d'une offre et d'un partenaire.
 * Une date vide rend désormais la période invalide : les offres et partenaires publiés sans l'une de leurs dates
 * reçoivent une période d'aujourd'hui pour 90 jours (début gardé s'il est posé), pour ne pas disparaître.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            $table->dropColumn('payment_required');
            $table->unsignedSmallInteger('offer_display_days')->nullable()->after('description');
            $table->unsignedSmallInteger('partner_display_days')->nullable()->after('offer_display_days');
        });

        $today = now()->toDateString();
        $end = now()->addDays(89)->toDateString();
        foreach (['offers', 'partners'] as $table) {
            DB::table($table)->where('status', 'published')->whereNull('starts_at')->update(['starts_at' => $today]);
            DB::table($table)->where('status', 'published')->whereNull('expires_at')->update(['expires_at' => $end]);
        }
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            $table->dropColumn(['offer_display_days', 'partner_display_days']);
            $table->boolean('payment_required')->default(false)->after('description');
        });
    }
};
