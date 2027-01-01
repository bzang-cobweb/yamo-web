<?php

namespace Modules\Subscription\Tests\Feature\Conversation;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Services\BookingService;
use Modules\Partner\Enums\PartnerStatusEnum;
use Modules\Partner\Models\Partner;
use Modules\Partner\Services\PartnerNotifierService;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Services\SubscriptionService;
use Tests\TestCase;

/** « Messages » : « Concerne » (offres, partenaires) puis ses sujets (décision 2026-12-09-filtre-messages-offres-partenaires). */
class ConversationFiltersTest extends TestCase
{
    use RefreshDatabase;

    public function test_messages_are_filtered_by_offers_or_partners_then_by_their_subjects(): void
    {
        config(['offer.domain' => 'rental']);
        $cameroon = Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        $this->seed(OfferDatabaseSeeder::class);
        Notification::fake();
        Setting::current()->update(['subscription_notify_user_id' => User::factory()->create()->getKey()]);

        $owner = User::factory()->create(['locale' => 'fr', 'first_name' => 'Awa', 'last_name' => 'Qwxyzlecteur', 'name' => 'awa.lecteur']);
        $offer = Offer::factory()->for($owner)->create(['status' => 'published', 'country_id' => $cameroon->getKey(), 'title' => ['fr' => 'Studio Bastos Qwxyz'], 'price' => '45000', 'details' => ['property_type' => 'studio', 'rental_type' => 'furnished']]);
        // Une demande, l'abonnement de l'offre ; la validation et l'abonnement d'un partenaire.
        app(BookingService::class)->request($guest = User::factory()->create(['first_name' => 'Zéphyrin', 'last_name' => 'Ondoua', 'name' => 'zephyrin']), $offer, ['check_in' => today()->addDays(10)->toDateString(), 'check_out' => today()->addDays(12)->toDateString(), 'guests' => 1, 'message' => 'Arrivée par le train de nuit']);
        // L'abonnement d'offres est celui d'un pack acheté par le compte (contrat 2026-12-14-acheter-un-pack).
        app(SubscriptionService::class)->buyPack((int) $owner->getKey(), Subscription::factory()->create(['type' => 'offer', 'country_id' => $cameroon->getKey(), 'months' => 1, 'price' => 25000]), $owner);
        $partner = Partner::factory()->for($cameroon)->create(['status' => PartnerStatusEnum::PUBLISHED, 'name' => ['fr' => 'Agence Ndogbong Qwxyz']]);
        $partner->users()->attach($owner->getKey(), ['is_admin' => true]);
        app(PartnerNotifierService::class)->startThread($partner);
        $partnerName = (string) $partner->getTranslation('name', 'fr');
        app(SubscriptionService::class)->request($partner, Subscription::factory()->create(['type' => 'partner', 'country_id' => $cameroon->getKey(), 'months' => 6, 'price' => 25000]), $owner);

        // Chaque carte par sa ligne grise ; celle d'un groupe, « l'auteur : l'étape », par l'auteur.
        $line = fn (array $item): string => Str::before((string) $item['subtitle'], ' : ');
        $cards = fn (string $query): array => array_map($line, $this->actingAs($owner, 'sanctum')->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])
            ->getJson('/api/v1/lists/conversations'.$query)->assertOk()->json('data.items'));

        $this->assertCount(4, $cards(''));
        $this->assertCount(2, $cards('?filter[about]=offers'));
        $this->assertCount(2, $cards('?filter[about]=partners'));
        // Un abonnement, comme une demande : le sous-titre du fil et le statut (décision 2026-12-10-carte-abonnement-comme-fil).
        $this->assertSame(['Abonnement · 6 mois · Paiement en attente'], $cards('?filter[about]=partners&filter[topic][]=partner_subscription'));
        $this->assertSame(['Stay'], $cards('?filter[about]=partners&filter[topic][]=validation'));
        $this->assertCount(1, $cards('?filter[about]=offers&filter[topic][]=offer_subscription'));
        $this->assertCount(2, $cards('?filter[about]=offers&filter[topic][]=booking&filter[topic][]=offer_subscription'));
        // Un sujet d'un autre « Concerne », ou sans « Concerne » : ignoré.
        $this->assertCount(2, $cards('?filter[about]=partners&filter[topic][]=booking'));
        $this->assertCount(4, $cards('?filter[topic][]=validation'));

        // Lues ou non, pour lui : la demande reçue et la validation sont non lues, les deux abonnements qu'il a demandés lus
        // (décision 2026-12-09-filtre-messages-lus) ; avec « Concerne ».
        $this->assertEqualsCanonicalizing([$offer->getTranslation('title', 'fr')."\nSéjour ".Booking::query()->latest('id')->firstOrFail()->period('fr'), 'Stay'], $cards('?filter[read]=unread'));
        $this->assertCount(2, $cards('?filter[read]=read'));
        $this->assertCount(4, $cards('?filter[read]=any'));
        $this->assertSame(['Stay'], $cards('?filter[about]=partners&filter[read]=unread'));

        // Sous les filtres, ses messages non lus, filtres compris ; aucun : rien (décision 2026-12-09-messages-non-lus-filtres).
        $heading = fn (string $query): ?string => $this->actingAs($owner, 'sanctum')->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])
            ->getJson('/api/v1/lists/conversations'.$query)->assertOk()->json('data.heading.title');
        $this->assertSame('2 messages non lus', $heading(''));
        $this->assertSame('1 message non lu', $heading('?filter[about]=partners'));
        $this->assertNull($heading('?filter[read]=read'));
        $this->assertSame('1 message non lu', $heading('?search=ondoua'));

        // Le statut d'un sujet, quand il est le seul coché (décision 2026-12-09-filtre-messages-statuts) : la demande en attente,
        // le dernier abonnement de l'offre et du partenaire en attente de paiement, le partenaire validé.
        $this->assertCount(1, $cards('?filter[about]=offers&filter[topic][]=booking&filter[status_booking][]=pending'));
        $this->assertCount(0, $cards('?filter[about]=offers&filter[topic][]=booking&filter[status_booking][]=accepted'));
        $this->assertCount(1, $cards('?filter[about]=offers&filter[topic][]=offer_subscription&filter[status_offer_subscription][]=pending'));
        $this->assertCount(0, $cards('?filter[about]=offers&filter[topic][]=offer_subscription&filter[status_offer_subscription][]=validated'));
        $this->assertSame(['Stay'], $cards('?filter[about]=partners&filter[topic][]=validation&filter[status_validation][]=published'));
        $this->assertCount(0, $cards('?filter[about]=partners&filter[topic][]=validation&filter[status_validation][]=pending'));
        $this->assertSame(['Abonnement · 6 mois · Paiement en attente'], $cards('?filter[about]=partners&filter[topic][]=partner_subscription&filter[status_partner_subscription][]=pending'));
        // Deux sujets cochés : le statut, caché dans l'app, ne filtre pas.
        $this->assertCount(2, $cards('?filter[about]=offers&filter[topic][]=booking&filter[topic][]=offer_subscription&filter[status_booking][]=accepted'));
        $status = collect($this->actingAs($owner, 'sanctum')->getJson('/api/v1/lists/conversations')->json('data.filters'))->firstWhere('name', 'status_booking');
        $this->assertSame([['field' => 'topic', 'value' => 'booking', 'values' => ['booking']], [['field' => 'about', 'value' => 'offers', 'values' => ['offers']]]], [$status['visible_when'], $status['visible_when_also']]);

        // La recherche (décision 2026-12-09-recherche-messages) : l'autre partie, le texte d'un message, le titre de l'offre, le
        // nom du partenaire ; jamais soi-même.
        $search = fn (string $term): array => $cards('?search='.urlencode($term));
        $this->assertCount(1, $search('ondoua'));
        $this->assertCount(1, $search('train de nuit'));
        $this->assertCount(1, $search((string) $offer->getTranslation('title', 'fr')));
        $this->assertCount(2, $search((string) $partner->getTranslation('name', 'fr')));
        $this->assertSame([], $search((string) $owner->last_name));

        // En tête de chaque carte, l'auteur du dernier message, le lecteur compris, sa photo ou ses initiales ; une étape sans
        // auteur est « Administrateur » ; dessous, ce dont parle la conversation (décision 2026-12-09-cartes-messages-expediteur).
        // Celles du partenaire sont des groupes : le partenaire en tête, puis « l'auteur : l'étape », le texte envoyé dessous
        // (décisions 2026-12-09-conversation-groupe, 2026-12-09-carte-groupe-auteur).
        $all = collect($this->actingAs($owner, 'sanctum')->getJson('/api/v1/lists/conversations')->json('data.items'))->keyBy($line);
        $this->assertSame((string) $guest->display_name, $all[$offer->getTranslation('title', 'fr')."\nSéjour ".Booking::query()->latest('id')->firstOrFail()->period('fr')]['title']);
        $this->assertSame($partnerName, $all['Stay']['title']);
        $this->assertStringStartsWith('Stay : ', $all['Stay']['subtitle']);
        $this->assertSame($partnerName, $all['Abonnement · 6 mois · Paiement en attente']['title']);
        $this->assertSame((string) $owner->display_name, $all["Pack 1 annonce\nPack 1 annonce · 1 mois · Paiement en attente"]['title']);
        // Nommé, son nom en tête de sa carte (« messages cards le nom du pack n'est pas affiché »).
        // Le pack acheté (les offres fabriquées ont chacune le leur, décision 2026-12-15-offre-affichee-seulement-dans-un-pack).
        SubscriptionPack::query()->where('type', 'offer')->whereHas('subscriptions')->sole()->update(['name' => 'Studios de Douala']);
        $named = collect($this->actingAs($owner, 'sanctum')->getJson('/api/v1/lists/conversations')->json('data.items'))->keyBy($line);
        $this->assertTrue($named->has("Studios de Douala\nPack 1 annonce · 1 mois · Paiement en attente"));
        $this->assertSame(['avatar_inline'], $all->pluck('image_layout')->unique()->values()->all());

        // Les sujets suivent « Concerne » : leurs options portent leur parent.
        $topic = collect($this->actingAs($owner, 'sanctum')->getJson('/api/v1/lists/conversations')->json('data.filters'))->firstWhere('name', 'topic');
        $this->assertSame('about', $topic['depends_on']);
        // « Équipe Stay » : un sujet par sorte de fil ouvert par l'équipe (décision 2026-12-25-filtre-messages-equipe).
        $this->assertSame(['offers' => 4, 'partners' => 2, 'team' => 7], array_count_values(array_column($topic['options'], 'parent')));
        $this->assertSame(['Annonce désactivée', 'Annonce supprimée', 'Avis retiré', 'Réponse retirée', 'Avertissement', 'Compte suspendu', 'Compte fermé'], array_values(array_column(array_filter($topic['options'], fn (array $option): bool => $option['parent'] === 'team'), 'label')));
    }

    /**
     * Une conversation d'un partenaire est un groupe, même à deux participants : sa carte porte la photo (ou les initiales)
     * et le nom du partenaire, puis « l'auteur : l'étape » ; une demande, à deux, garde l'auteur (décision
     * 2026-12-09-conversation-groupe).
     */
    public function test_a_partner_conversation_is_a_group_even_with_two_participants(): void
    {
        config(['offer.domain' => 'rental']);
        $cameroon = Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        Notification::fake();
        $owner = User::factory()->create(['locale' => 'fr', 'first_name' => 'Awa', 'last_name' => 'Qwxyzlecteur', 'name' => 'awa.lecteur']);
        $partner = Partner::factory()->for($cameroon)->create(['status' => PartnerStatusEnum::PUBLISHED, 'name' => ['fr' => 'Agence Ndogbong Qwxyz']]);
        $partner->users()->attach($owner->getKey(), ['is_admin' => true]);
        $partner->users()->attach(User::factory()->create(['first_name' => 'Paul', 'last_name' => 'Mbarga'])->getKey(), ['is_admin' => true]);
        app(PartnerNotifierService::class)->startThread($partner);
        $conversation = $partner->conversation(Conversation::TOPIC_VALIDATION);
        $this->assertTrue($conversation->is_group);
        $this->assertSame(2, $conversation->participants()->count());

        $card = collect($this->actingAs($owner, 'sanctum')->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])
            ->getJson('/api/v1/lists/conversations')->assertOk()->json('data.items'))->firstWhere('id', $conversation->uuid);

        $this->assertSame('Agence Ndogbong Qwxyz', $card['title']);
        $this->assertStringStartsWith('Stay : ', $card['subtitle']);
        $this->assertSame('AN', $card['initials']);
        // Dans son fil, un groupe : les initiales gardées, le nom de l'app compris (décision 2026-12-09-icone-utilisateur).
        $page = $this->actingAs($owner, 'sanctum')->getJson('/api/v1/conversations/'.$conversation->uuid)->assertOk()->json('data');
        $this->assertTrue($page['group']);
        $this->assertSame('S', $page['history'][0]['actor']['initials']);
        $this->assertSame('avatar_inline', $card['image_layout']);
        $this->assertNotNull($card['date']);
    }
}
