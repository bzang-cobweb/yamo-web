<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * « Vente » devient une valeur du type d'offre (décision 2026-12-06-vente-type-offre) : une offre à vendre prend
 * `rental_type = sale`, et la clé `transaction` disparaît de toutes les offres.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('offers')->where('details', 'like', '%"transaction"%')->orderBy('id')->each(function (object $offer): void {
            $details = json_decode((string) $offer->details, true) ?: [];
            if (($details['transaction'] ?? null) === 'sale') {
                $details['rental_type'] = 'sale';
            }
            unset($details['transaction']);
            DB::table('offers')->where('id', $offer->id)->update(['details' => json_encode($details)]);
        });
    }

    public function down(): void
    {
        DB::table('offers')->where('details', 'like', '%"rental_type":"sale"%')->orderBy('id')->each(function (object $offer): void {
            $details = json_decode((string) $offer->details, true) ?: [];
            $details['transaction'] = 'sale';
            $details['rental_type'] = null;
            DB::table('offers')->where('id', $offer->id)->update(['details' => json_encode($details)]);
        });
    }
};
