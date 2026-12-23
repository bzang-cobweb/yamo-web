<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Une réservation garde sa copie de l'annonce et lui survit (contrat 2026-12-23-supprimer-ou-archiver-une-annonce) :
 * l'annonceur, le pays, l'adresse, le titre, le prix et les détails ; `offer_id` passe à `null` si l'annonce est effacée.
 * Additive ; les réservations existantes reçoivent les infos actuelles de leur annonce.
 */
return new class extends Migration
{
    /** Jamais copiés : ils ne servent que jusqu'à la fin du séjour (`Domain::accessAttributes()`). */
    private const PRIVATE_DETAILS = ['available_from', 'arrival_instructions'];

    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->foreignId('host_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('country_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('address_id')->nullable()->constrained()->nullOnDelete();
            $table->json('offer_title')->nullable();
            $table->string('offer_locale', 8)->nullable();
            $table->decimal('offer_price', 12, 2)->nullable();
            $table->json('details')->nullable();
            $table->index(['host_id', 'status']);
        });

        DB::table('bookings')->join('offers', 'offers.id', '=', 'bookings.offer_id')
            ->leftJoin('offer_addresses', 'offer_addresses.offer_id', '=', 'offers.id')
            ->select(['bookings.id', 'bookings.type', 'bookings.unit_price', 'offers.user_id', 'offers.country_id', 'offer_addresses.address_id', 'offers.title', 'offers.locale', 'offers.price', 'offers.details'])
            ->chunkById(500, function ($bookings): void {
                foreach ($bookings as $booking) {
                    $details = json_decode((string) $booking->details, true);
                    DB::table('bookings')->where('id', $booking->id)->update([
                        'host_id' => $booking->user_id,
                        'country_id' => $booking->country_id,
                        'address_id' => $booking->address_id,
                        'offer_title' => $booking->title,
                        'offer_locale' => $booking->locale,
                        // Le prix figé à la demande d'un séjour ; une visite n'en a pas : celui de l'annonce.
                        'offer_price' => ($booking->type === 'stay' ? $booking->unit_price : null) ?? $booking->price,
                        'details' => is_array($details) ? json_encode(Arr::except($details, self::PRIVATE_DETAILS)) : null,
                    ]);
                }
            }, 'bookings.id', 'id');

        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropForeign(['offer_id']);
        });
        Schema::table('bookings', function (Blueprint $table): void {
            $table->unsignedBigInteger('offer_id')->nullable()->change();
            $table->foreign('offer_id')->references('id')->on('offers')->nullOnDelete();
        });
    }

    public function down(): void
    {
        // `offer_id` reste facultatif : une réservation dont l'annonce a été effacée ne s'enlève pas pour revenir en arrière.
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropForeign(['offer_id']);
        });
        Schema::table('bookings', function (Blueprint $table): void {
            $table->foreign('offer_id')->references('id')->on('offers')->cascadeOnDelete();
            $table->dropConstrainedForeignId('address_id');
            $table->dropConstrainedForeignId('country_id');
            $table->dropForeign(['host_id']);
            $table->dropIndex(['host_id', 'status']);
            $table->dropColumn(['host_id', 'offer_title', 'offer_locale', 'offer_price', 'details']);
        });
    }
};
