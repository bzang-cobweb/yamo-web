<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Les formules d'abonnement (décision 2026-12-04-formules-abonnement) : la table `subscriptions` devient
 * `user_subscriptions` (chaque abonnement pris pour une offre ou un partenaire) et `subscriptions` liste les formules,
 * par type (offre, partenaire) et par pays, de 1, 3, 6 et 12 mois, chacune avec son prix dans la devise du pays (0 :
 * gratuite). Un abonnement pris garde sa formule et sa durée en mois. Chaque pays actif reçoit huit formules gratuites
 * (offre et partenaire, 1, 3, 6 et 12 mois), que le back-office règle ensuite.
 */
return new class extends Migration
{
    /** Les durées proposées, en mois. */
    private const MONTHS = [1, 3, 6, 12];

    public function up(): void
    {
        Schema::rename('subscriptions', 'user_subscriptions');

        Schema::create('subscriptions', function (Blueprint $table): void {
            $table->id();
            // `offer` ou `partner` : ce qu'elle prolonge.
            $table->string('type', 30);
            $table->foreignId('country_id')->constrained('countries')->cascadeOnDelete();
            $table->unsignedTinyInteger('months');
            // Dans la devise du pays ; 0 : gratuite, validée tout de suite.
            $table->unsignedInteger('price')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['type', 'country_id', 'months']);
        });

        Schema::table('user_subscriptions', function (Blueprint $table): void {
            $table->foreignId('subscription_id')->nullable()->after('user_id')->constrained('subscriptions')->nullOnDelete();
            $table->unsignedTinyInteger('months')->default(0)->after('status');
        });
        // Les abonnements déjà pris, en jours : leur durée en mois (90 jours : 3 mois).
        foreach (DB::table('user_subscriptions')->get(['id', 'days']) as $row) {
            DB::table('user_subscriptions')->where('id', $row->id)->update(['months' => max(1, (int) round(((int) $row->days) / 30))]);
        }
        Schema::table('user_subscriptions', function (Blueprint $table): void {
            $table->dropColumn('days');
        });

        $now = now();
        foreach (DB::table('countries')->where('active', true)->pluck('id') as $countryId) {
            foreach (['offer', 'partner'] as $type) {
                foreach (self::MONTHS as $months) {
                    DB::table('subscriptions')->insert(['type' => $type, 'country_id' => $countryId, 'months' => $months, 'price' => 0, 'active' => true, 'created_at' => $now, 'updated_at' => $now]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('user_subscriptions', function (Blueprint $table): void {
            $table->unsignedSmallInteger('days')->default(0)->after('status');
        });
        foreach (DB::table('user_subscriptions')->get(['id', 'months']) as $row) {
            DB::table('user_subscriptions')->where('id', $row->id)->update(['days' => ((int) $row->months) * 30]);
        }
        Schema::table('user_subscriptions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('subscription_id');
            $table->dropColumn('months');
        });
        Schema::dropIfExists('subscriptions');
        Schema::rename('user_subscriptions', 'subscriptions');
    }
};
