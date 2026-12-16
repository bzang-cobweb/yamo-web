<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Un achat est toujours celui d'un pack (décision 2026-12-16-achat-rattache-au-pack) : `subscription_pack_id` le dit
 * seul, obligatoire ; le morph `subscribable` est retiré. Avant : le pack repris du morph quand il manquait ; un achat
 * d'offre d'avant les packs, sans pack (en attente ou refusé), reçoit un pack à lui, sans dates, comme un achat.
 */
return new class extends Migration
{
    private const PACK = 'Modules\Subscription\Models\SubscriptionPack';

    private const OFFER = 'Modules\Offer\Models\Offer';

    public function up(): void
    {
        // Les achats d'un pack supprimé depuis (supprimer un pack retire ses achats ; restés d'avant) : partis avec lui.
        DB::table('user_subscriptions')->whereNull('subscription_pack_id')->where('subscribable_type', self::PACK)
            ->whereNotIn('subscribable_id', DB::table('subscription_packs')->select('id'))->delete();
        DB::table('user_subscriptions')->whereNull('subscription_pack_id')->where('subscribable_type', self::PACK)
            ->update(['subscription_pack_id' => DB::raw('subscribable_id')]);

        foreach (DB::table('user_subscriptions')->whereNull('subscription_pack_id')->where('subscribable_type', self::OFFER)->get() as $row) {
            $offer = DB::table('offers')->where('id', $row->subscribable_id)->first();
            $plan = $row->subscription_id === null ? null : DB::table('subscriptions')->where('id', $row->subscription_id)->first();
            if ($offer === null) {
                DB::table('user_subscriptions')->where('id', $row->id)->delete();

                continue;
            }
            $pack = DB::table('subscription_packs')->insertGetId([
                'type' => 'offer',
                'user_id' => $offer->user_id,
                'country_id' => $plan->country_id ?? $offer->country_id,
                'subscription_id' => $row->subscription_id,
                'max_items' => max(1, (int) ($plan->max_items ?? 1)),
                'created_at' => $row->created_at ?? now(),
                'updated_at' => now(),
            ]);
            DB::table('user_subscriptions')->where('id', $row->id)->update(['subscription_pack_id' => $pack]);
        }

        $orphans = DB::table('user_subscriptions')->whereNull('subscription_pack_id')->count();
        if ($orphans > 0) {
            throw new RuntimeException("{$orphans} abonnement(s) sans pack : à rattacher avant de retirer le morph.");
        }

        Schema::table('user_subscriptions', function (Blueprint $table): void {
            $table->dropForeign(['subscription_pack_id']);
        });
        Schema::table('user_subscriptions', function (Blueprint $table): void {
            // Supprimé avec son pack (un pack supprimé retire déjà ses achats).
            $table->foreignId('subscription_pack_id')->nullable(false)->change();
            $table->foreign('subscription_pack_id')->references('id')->on('subscription_packs')->cascadeOnDelete();
        });
        // L'index du morph garde le nom d'avant le renommage de la table (`subscriptions_…`).
        foreach (['subscriptions_subscribable_type_subscribable_id_index', 'user_subscriptions_subscribable_type_subscribable_id_index'] as $index) {
            if (Schema::hasIndex('user_subscriptions', $index)) {
                Schema::table('user_subscriptions', fn (Blueprint $table) => $table->dropIndex($index));
            }
        }
        Schema::table('user_subscriptions', function (Blueprint $table): void {
            $table->dropColumn(['subscribable_type', 'subscribable_id']);
        });
    }

    public function down(): void
    {
        Schema::table('user_subscriptions', function (Blueprint $table): void {
            $table->dropForeign(['subscription_pack_id']);
        });
        Schema::table('user_subscriptions', function (Blueprint $table): void {
            $table->nullableMorphs('subscribable');
            $table->foreignId('subscription_pack_id')->nullable()->change();
            $table->foreign('subscription_pack_id')->references('id')->on('subscription_packs')->nullOnDelete();
        });
        DB::table('user_subscriptions')->update(['subscribable_type' => self::PACK, 'subscribable_id' => DB::raw('subscription_pack_id')]);
    }
};
