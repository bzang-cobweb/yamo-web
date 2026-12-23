<?php

namespace Tests\Feature;

use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use LogicException;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Subscription\Database\Seeders\OfferPackSeeder;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Models\SubscriptionPack;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

/**
 * Données de démonstration : un membre camerounais et 20 logements, rejouable,
 * refusé en production.
 */
class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
        Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        $this->seed(OfferDatabaseSeeder::class);
        // Les formules de packs, dont celle de 20 offres des packs « Démo ».
        $this->seed(OfferPackSeeder::class);
    }

    public function test_a_member_with_20_offers_in_cameroon_and_replaying_adds_nothing(): void
    {
        Storage::fake('public');
        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);

        $member = User::query()->where('email', DemoSeeder::EMAIL)->sole();
        $this->assertSame(['member'], $member->getRoleNames()->all());
        // Ses 20 logements et ses quatre ventes (décision 2026-12-06-demo-ventes-du-membre).
        $this->assertSame(24, Offer::query()->where('user_id', $member->getKey())->count());
        $this->assertSame(4, Offer::query()->where('user_id', $member->getKey())->where('details->rental_type', 'sale')->count());
        // 16 du membre, plus trois du premier visiteur : meublé, location, colocation, à la même adresse
        // (décisions 2026-11-21-demo-logement-autre-membre et 2026-11-21-demo-autre-membre-location-colocation),
        // plus quatre pour chacun des visiteurs 2 et 3 (décision 2026-12-01-demo-logements-des-visiteurs), plus trois ventes
        // et un terrain à louer du visiteur 3 (décision 2026-12-06-contrat-vente), plus quatre ventes du visiteur 2 (décision
        // 2026-12-06-demo-ventes-yaounde), plus les quatre ventes du membre (décision 2026-12-06-demo-ventes-du-membre).
        $this->assertSame(39, Offer::query()->where('status', 'published')->count());
        // Toutes affichées, chacune dans le pack « Démo » de son propriétaire, en cours ; un seul par propriétaire, même
        // rejoué (décision 2026-12-15-offre-affichee-seulement-dans-un-pack).
        $this->assertSame(39, Offer::query()->where('status', 'published')->visibleToOthers()->count() + Offer::query()->where('status', 'published')->whereHas('user', fn ($user) => $user->whereNull('identified_at'))->count());
        $this->assertSame(0, Offer::query()->where('status', 'published')->whereNull('subscription_pack_id')->count());
        $packs = SubscriptionPack::query()->where('name', DemoSeeder::PACK_NAME)->get();
        $this->assertSame($packs->pluck('user_id')->unique()->count(), $packs->count());
        $packs->each(fn (SubscriptionPack $pack) => $this->assertTrue($pack->expires_at->gte(today()) && $pack->usedPlaces() <= $pack->max_items));
        // Chaque pack a son abonnement validé, un seul même rejoué, aux dates du pack, et son fil déjà lu (décision
        // 2026-12-23-demo-packs-avec-abonnement).
        $this->assertSame(0, SubscriptionPack::query()->whereNull('expires_at')->count());
        SubscriptionPack::query()->get()->each(function (SubscriptionPack $pack): void {
            $purchase = $pack->subscriptions()->sole();
            $this->assertSame([SubscriptionStatusEnum::VALIDATED, $pack->expires_at->toDateString()], [$purchase->status, $purchase->expires_at->toDateString()]);
            // Le pack gratuit d'office, à la première publication, n'a pas de fil.
            if ($pack->name === null && ! $pack->isPromotion()) {
                return;
            }
            $conversation = $pack->conversation(Conversation::TOPIC_SUBSCRIPTION);
            $this->assertSame([2, 0], [$conversation->messages()->count(), (int) $conversation->participants()->newPivotQuery()->sum('unread_count')]);
        });
        $this->assertSame([3000], $packs->map(fn (SubscriptionPack $pack): int => (int) $pack->purchase()->amount)->unique()->values()->all());
        $this->assertSame(11, Offer::query()->where('details->rental_type', 'sale')->count());
        $others = Offer::query()->whereRelation('user', 'email', 'demo-visiteur-1@example.test')->orderBy('id')->get();
        $this->assertSame(['demo-visiteur-1@example.test'], $others->map(fn (Offer $offer) => $offer->user->email)->unique()->values()->all());
        $this->assertSame(['furnished', 'long_term', 'shared'], $others->map(fn (Offer $offer) => $offer->detail('rental_type'))->all());
        $this->assertCount(1, $others->map(fn (Offer $offer) => $offer->offerAddress?->address_id)->unique());
        $others->each(fn (Offer $offer) => $this->assertCount(2, $offer->getMedia(Offer::PHOTOS)));
        // Personne ne réserve chez lui : l'API le refuse, et le seeder, qui passe par le service, ne doit pas le faire.
        $this->assertSame(0, Booking::query()->whereHas('offer', fn ($offer) => $offer->whereColumn('offers.user_id', 'bookings.user_id'))->count());
        // La devise des offres : celle de leur pays (décision 2026-11-25-devise-du-pays).
        $this->assertSame(['XAF'], Offer::query()->with('country')->get()->pluck('currency')->unique()->values()->all());
        // Le nombre de salles de bain, partout : 1, ou 2 à partir de trois chambres (décision 2026-11-21-salles-de-bain).
        Offer::query()->get()->each(fn (Offer $offer) => $this->assertSame((int) $offer->detail('bedrooms') >= 3 ? 2 : 1, $offer->detail('bathrooms')));
        // Le téléphone et l'e-mail de démonstration de leur propriétaire (décision 2026-11-21-contact-offre).
        $this->assertSame([[DemoSeeder::PHONES[0], DemoSeeder::EMAIL]], Offer::query()->where('user_id', $member->getKey())->get()->map(fn (Offer $offer): array => [$offer->phone, $offer->email])->unique()->values()->all());
        $this->assertSame([[DemoSeeder::PHONES[1], 'demo-visiteur-1@example.test']], $others->map(fn (Offer $offer): array => [$offer->phone, $offer->email])->unique()->values()->all());
        // Ses cinq adresses, plus sa résidence, comme chaque visiteur (décision 2026-12-07-pays-region-de-la-residence).
        $this->assertSame(6, $member->addresses()->count());
        $this->assertSame('Douala', $member->residenceAddress()?->city);
        // Hors du compte de démonstration, chaque type de bien et de location : publiés, identifiés, une adresse
        // par visiteur, leurs coordonnées (décision 2026-12-01-demo-logements-des-visiteurs).
        $notMember = Offer::query()->where('user_id', '!=', $member->getKey())->where('status', 'published')->get();
        $this->assertEqualsCanonicalizing(['apartment', 'house', 'studio', 'room', 'land'], $notMember->map(fn (Offer $offer) => $offer->detail('property_type'))->unique()->values()->all());
        $this->assertEqualsCanonicalizing(
            // Plus les ventes (sans type de location) et le terrain à louer (décision 2026-12-06-contrat-vente).
            ['apartment/furnished', 'apartment/long_term', 'house/furnished', 'house/long_term', 'room/shared', 'studio/furnished', 'studio/long_term', 'house/sale', 'room/sale', 'land/sale', 'land/long_term', 'apartment/sale', 'studio/sale'],
            $notMember->map(fn (Offer $offer) => $offer->detail('property_type').'/'.$offer->detail('rental_type'))->unique()->values()->all(),
        );
        foreach ([2, 3] as $number) {
            $visitor = User::query()->where('email', 'demo-visiteur-'.$number.'@example.test')->sole();
            $offers = Offer::query()->where('user_id', $visitor->getKey())->get();
            // Quatre logements chacun ; le visiteur 3 : plus trois ventes et un terrain à louer (décision
            // 2026-12-06-contrat-vente) ; le visiteur 2 : plus quatre ventes (décision 2026-12-06-demo-ventes-yaounde).
            $this->assertCount(8, $offers);
            $this->assertNotNull($visitor->identified_at);
            $this->assertCount(1, $offers->map(fn (Offer $offer) => $offer->offerAddress?->address_id)->unique());
            $this->assertSame([[DemoSeeder::PHONES[$number], $visitor->email]], $offers->map(fn (Offer $offer): array => [$offer->phone, $offer->email])->unique()->values()->all());
            $offers->each(fn (Offer $offer) => $this->assertCount(2, $offer->getMedia(Offer::PHOTOS)));
        }
        // Deux photos dessinées par logement, pas plus au second passage.
        $this->assertSame(86, Media::query()->count());
        // Optimisées comme depuis l'app : du WebP (décision 2026-11-24-avatar-photos-offre-conversions).
        $photo = (string) Storage::disk('public')->get(Media::query()->first()->getPathRelativeToRoot());
        $this->assertStringStartsWith('RIFF', $photo);
        $this->assertSame('WEBP', substr($photo, 8, 4));
    }

    public function test_refused_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->expectException(LogicException::class);
        $this->seed(DemoSeeder::class);
    }
}
