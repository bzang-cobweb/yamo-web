<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Offer\Models\Offer;

/**
 * Une offre dans un pack (contrat 2026-12-14-abonnements-packs) : son pack, dont elle recopie les dates. Chaque offre qui
 * a déjà eu un abonnement validé en devient le seul membre d'un pack d'une offre, à ses dates ; tous ses abonnements y
 * sont rattachés.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('offers', function (Blueprint $table): void {
            $table->foreignId('subscription_pack_id')->nullable()->after('expires_at')->constrained('subscription_packs')->nullOnDelete();
        });

        $type = (new Offer)->getMorphClass();
        $offerIds = DB::table('user_subscriptions')->where('subscribable_type', $type)->where('status', 'validated')->distinct()->pluck('subscribable_id');
        foreach (DB::table('offers')->whereIn('id', $offerIds)->whereNotNull('country_id')->get(['id', 'user_id', 'country_id', 'starts_at', 'expires_at']) as $offer) {
            $latest = DB::table('user_subscriptions')->where('subscribable_type', $type)->where('subscribable_id', $offer->id)->where('status', 'validated')->orderByDesc('id')->first(['subscription_id']);
            $pack = DB::table('subscription_packs')->insertGetId([
                'type' => 'offer',
                'user_id' => $offer->user_id,
                'country_id' => $offer->country_id,
                'subscription_id' => $latest?->subscription_id,
                'max_items' => 1,
                'starts_at' => $offer->starts_at,
                'expires_at' => $offer->expires_at,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('offers')->where('id', $offer->id)->update(['subscription_pack_id' => $pack]);
            DB::table('user_subscriptions')->where('subscribable_type', $type)->where('subscribable_id', $offer->id)->update(['subscription_pack_id' => $pack]);
        }
    }

    public function down(): void
    {
        $packs = DB::table('offers')->whereNotNull('subscription_pack_id')->pluck('subscription_pack_id');
        Schema::table('offers', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('subscription_pack_id');
        });
        DB::table('user_subscriptions')->whereIn('subscription_pack_id', $packs)->update(['subscription_pack_id' => null]);
        DB::table('subscription_packs')->whereIn('id', $packs)->delete();
    }
};
