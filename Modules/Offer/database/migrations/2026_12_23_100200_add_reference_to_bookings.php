<?php

use App\Support\Reference;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * La référence d'une réservation, à part de son identifiant (décision 2026-12-12-references) : « STAY-CMBK-7K3F9Q ».
 * Les réservations existantes en reçoivent une ; le retour arrière retire la colonne.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->string('reference', 32)->nullable()->unique()->after('id');
        });

        $taken = fn (string $reference): bool => DB::table('bookings')->where('reference', $reference)->exists();
        DB::table('bookings')
            ->leftJoin('offers', 'offers.id', '=', 'bookings.offer_id')
            ->leftJoin('countries', 'countries.id', '=', 'offers.country_id')
            ->whereNull('bookings.reference')
            ->orderBy('bookings.id')
            ->select(['bookings.id', 'countries.code'])
            ->get()
            ->each(fn (object $booking) => DB::table('bookings')->where('id', $booking->id)->update([
                'reference' => Reference::make($booking->code, Reference::BOOKING, $taken),
            ]));
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropUnique(['reference']);
            $table->dropColumn('reference');
        });
    }
};
