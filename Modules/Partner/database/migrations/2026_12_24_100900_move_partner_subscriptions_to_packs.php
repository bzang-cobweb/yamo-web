<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Les partenaires déjà abonnés prennent leur pack (décision 2026-12-16-pack-partenaire) : un pack `partner` d'une place,
 * détenu par l'auteur de leur premier abonnement (sinon leur premier administrateur), avec leurs dates et leur dernière
 * formule ; leurs abonnements et leur fil d'abonnement y passent.
 */
return new class extends Migration
{
    private const PARTNER = 'Modules\Partner\Models\Partner';

    private const PACK = 'Modules\Subscription\Models\SubscriptionPack';

    public function up(): void
    {
        $partnerIds = DB::table('user_subscriptions')->where('subscribable_type', self::PARTNER)->distinct()->pluck('subscribable_id');
        foreach ($partnerIds as $partnerId) {
            $partner = DB::table('partners')->where('id', $partnerId)->first();
            if ($partner === null || $partner->subscription_pack_id !== null) {
                continue;
            }
            $subscriptions = DB::table('user_subscriptions')->where('subscribable_type', self::PARTNER)->where('subscribable_id', $partnerId)->orderBy('id')->get();
            $holder = $subscriptions->first()->user_id
                ?? DB::table('partner_users')->where('partner_id', $partnerId)->orderByDesc('is_admin')->orderBy('created_at')->value('user_id');
            if ($holder === null) {
                continue;
            }
            $plan = $subscriptions->where('status', 'validated')->last()?->subscription_id ?? $subscriptions->last()->subscription_id;
            $packId = DB::table('subscription_packs')->insertGetId([
                'type' => 'partner',
                'user_id' => $holder,
                'country_id' => $partner->country_id,
                'subscription_id' => $plan,
                'max_items' => 1,
                'starts_at' => $partner->starts_at,
                'expires_at' => $partner->expires_at,
                'created_at' => $subscriptions->first()->created_at ?? now(),
                'updated_at' => now(),
            ]);
            DB::table('partners')->where('id', $partnerId)->update(['subscription_pack_id' => $packId]);
            DB::table('user_subscriptions')->where('subscribable_type', self::PARTNER)->where('subscribable_id', $partnerId)
                ->update(['subscribable_type' => self::PACK, 'subscribable_id' => $packId, 'subscription_pack_id' => $packId]);
            DB::table('conversations')->where('topic', 'subscription')->where('subject_type', 'partner')->where('subject_id', $partnerId)
                ->update(['subject_type' => 'pack', 'subject_id' => $packId]);
        }
    }

    public function down(): void
    {
        $packs = DB::table('partners')->whereNotNull('subscription_pack_id')->pluck('subscription_pack_id', 'id');
        foreach ($packs as $partnerId => $packId) {
            DB::table('user_subscriptions')->where('subscription_pack_id', $packId)
                ->update(['subscribable_type' => self::PARTNER, 'subscribable_id' => $partnerId, 'subscription_pack_id' => null]);
            DB::table('conversations')->where('topic', 'subscription')->where('subject_type', 'pack')->where('subject_id', $packId)
                ->update(['subject_type' => 'partner', 'subject_id' => $partnerId]);
            DB::table('partners')->where('id', $partnerId)->update(['subscription_pack_id' => null]);
            DB::table('subscription_packs')->where('id', $packId)->delete();
        }
    }
};
