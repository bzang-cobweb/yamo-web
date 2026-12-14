<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les packs (contrat 2026-12-14-abonnements-packs) : une formule dit combien de cibles elle couvre (`max_items`, 1 pour
 * les formules existantes) ; un abonnement validé ouvre un pack, détenu par un compte, qui garde la période d'affichage et
 * que ses cibles recopient. Deux formules de même durée peuvent désormais différer par leur nombre de cibles.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->unsignedSmallInteger('max_items')->default(1)->after('months');
            $table->unique(['type', 'country_id', 'months', 'max_items']);
        });
        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->dropUnique(['type', 'country_id', 'months']);
        });

        Schema::create('subscription_packs', function (Blueprint $table): void {
            $table->id();
            // `offer` : ce qu'il couvre, comme le type de sa formule.
            $table->string('type', 30);
            // Le compte qui le détient : celui des cibles qu'il couvre.
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('country_id')->constrained('countries')->cascadeOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained('subscriptions')->nullOnDelete();
            $table->unsignedSmallInteger('max_items')->default(1);
            $table->date('starts_at')->nullable();
            $table->date('expires_at')->nullable();
            $table->timestamps();
            $table->index(['type', 'user_id']);
        });

        Schema::table('user_subscriptions', function (Blueprint $table): void {
            // Le pack qu'il a ouvert ou prolongé.
            $table->foreignId('subscription_pack_id')->nullable()->after('subscription_id')->constrained('subscription_packs')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('user_subscriptions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('subscription_pack_id');
        });
        Schema::dropIfExists('subscription_packs');
        Schema::table('subscriptions', function (Blueprint $table): void {
            // Échoue si deux formules ne diffèrent que par leur nombre de cibles : à retirer d'abord au back-office.
            $table->unique(['type', 'country_id', 'months']);
        });
        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->dropUnique(['type', 'country_id', 'months', 'max_items']);
            $table->dropColumn('max_items');
        });
    }
};
