<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * La période d'affichage d'une offre ou d'un partenaire est celle de son pack (décision
 * 2026-12-17-periode-lue-sur-le-pack) : leurs colonnes `starts_at` et `expires_at`, des copies, sont retirées.
 *
 * Avant : un pack peut être sans détenteur (un partenaire sans administrateur) ; un partenaire qui a des dates sans pack
 * (posées au back-office) en reçoit un à lui, avec ses dates. Une offre sans pack n'était jamais affichée : ses dates
 * partent. Une copie qui différait de son pack : le pack l'emporte.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_packs', function (Blueprint $table): void {
            $table->foreignId('user_id')->nullable()->change();
        });

        foreach (DB::table('partners')->whereNull('subscription_pack_id')->where(fn ($dates) => $dates->whereNotNull('starts_at')->orWhereNotNull('expires_at'))->get() as $partner) {
            $holder = DB::table('partner_users')->where('partner_id', $partner->id)->orderByDesc('is_admin')->orderBy('created_at')->value('user_id');
            $pack = DB::table('subscription_packs')->insertGetId([
                'type' => 'partner',
                'user_id' => $holder,
                'country_id' => $partner->country_id,
                'max_items' => 1,
                'starts_at' => $partner->starts_at,
                'expires_at' => $partner->expires_at,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('partners')->where('id', $partner->id)->update(['subscription_pack_id' => $pack]);
        }

        // L'index de la fin (`offers_paid_until_index`, d'avant son renommage) part avec la colonne.
        foreach (['offers_paid_until_index', 'offers_expires_at_index'] as $index) {
            if (Schema::hasIndex('offers', $index)) {
                Schema::table('offers', fn (Blueprint $table) => $table->dropIndex($index));
            }
        }
        foreach (['offers', 'partners'] as $table) {
            Schema::table($table, function (Blueprint $table): void {
                $table->dropColumn(['starts_at', 'expires_at']);
            });
        }
    }

    public function down(): void
    {
        foreach (['offers', 'partners'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->date('starts_at')->nullable();
                $table->date('expires_at')->nullable()->index();
            });
            foreach (DB::table($name)->whereNotNull('subscription_pack_id')->get(['id', 'subscription_pack_id']) as $row) {
                $pack = DB::table('subscription_packs')->where('id', $row->subscription_pack_id)->first(['starts_at', 'expires_at']);
                DB::table($name)->where('id', $row->id)->update(['starts_at' => $pack?->starts_at, 'expires_at' => $pack?->expires_at]);
            }
        }
    }
};
