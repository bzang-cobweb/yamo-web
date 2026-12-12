<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * L'échange d'un visiteur avec le propriétaire d'une offre devient une « question » (décision 2026-12-12-sujet-question) :
 * la table `offer_messages` devient `offer_questions`, et ses conversations passent du sujet `offer_message` à `question`,
 * avec la nouvelle classe de leur sujet. Aucune donnée perdue ; le retour arrière remet tout comme avant.
 */
return new class extends Migration
{
    private const OLD_CLASS = 'Modules\\Offer\\Models\\OfferMessage';

    private const NEW_CLASS = 'Modules\\Offer\\Models\\OfferQuestion';

    public function up(): void
    {
        Schema::rename('offer_messages', 'offer_questions');
        DB::table('conversations')->where('topic', 'offer_message')->update(['topic' => 'question']);
        DB::table('conversations')->where('subject_type', self::OLD_CLASS)->update(['subject_type' => self::NEW_CLASS]);
    }

    public function down(): void
    {
        DB::table('conversations')->where('subject_type', self::NEW_CLASS)->update(['subject_type' => self::OLD_CLASS]);
        DB::table('conversations')->where('topic', 'question')->update(['topic' => 'offer_message']);
        Schema::rename('offer_questions', 'offer_messages');
    }
};
