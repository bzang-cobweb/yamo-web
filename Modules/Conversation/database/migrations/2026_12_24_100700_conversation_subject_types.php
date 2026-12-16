<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Le type court du sujet d'une conversation (décision 2026-12-16-types-des-conversations) : `booking`, `offer_question`,
 * `offer`, `partner`, `pack` dans `conversations.subject_type`, à la place du nom de leur classe. Les autres tables morph
 * ne changent pas.
 */
return new class extends Migration
{
    /** @var array<string, string> */
    private const TYPES = [
        'booking' => 'Modules\Offer\Models\Booking',
        'offer_question' => 'Modules\Offer\Models\OfferQuestion',
        'offer' => 'Modules\Offer\Models\Offer',
        'partner' => 'Modules\Partner\Models\Partner',
        'pack' => 'Modules\Subscription\Models\SubscriptionPack',
    ];

    public function up(): void
    {
        foreach (self::TYPES as $type => $class) {
            DB::table('conversations')->where('subject_type', $class)->update(['subject_type' => $type]);
        }
    }

    public function down(): void
    {
        foreach (self::TYPES as $type => $class) {
            DB::table('conversations')->where('subject_type', $type)->update(['subject_type' => $class]);
        }
    }
};
