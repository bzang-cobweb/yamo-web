<?php

namespace Modules\Offer\Tests\Feature\Api;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Lists\OfferCardTitle;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\GuestReview;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferReview;
use Tests\TestCase;

/**
 * Avis sur les offres (décision 2026-11-19-contrat-avis-offres) : un membre note
 * une offre publiée d'un autre membre ; les listes montrent la moyenne et le
 * dernier commentaire, la fiche les derniers avis (`offer.reviews_shown`).
 */
class OfferReviewApiTest extends TestCase
{
    use RefreshDatabase;

    private Country $cameroon;

    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
        $this->cameroon = Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        $this->seed(OfferDatabaseSeeder::class);
    }

    private function member(string $firstName = 'Awa'): User
    {
        $user = User::factory()->create(['name' => $firstName, 'first_name' => $firstName, 'locale' => 'fr']);
        $user->assignRole(Role::findOrCreate(RoleEnum::MEMBER->value, 'web'));

        return $user;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function api(?User $user, string $method, string $uri, array $data = []): TestResponse
    {
        app('auth')->forgetGuards();
        // Pas de jeton gardé d'un appel précédent.
        $this->flushHeaders();
        $request = $this->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM']);

        if ($user !== null) {
            $request = $request->withToken($user->createToken('iPhone')->plainTextToken);
        }

        return $request->json($method, $uri, $data);
    }

    /** Un séjour terminé de `$user` dans `$offer` : il peut donner son avis (décision 2026-11-22-avis-apres-demande-terminee). */
    private function stayed(User $user, Offer $offer): User
    {
        Booking::factory()->for($offer)->for($user)->status(BookingStatusEnum::ACCEPTED)->create(['check_in' => today()->subDays(5), 'check_out' => today()->subDays(2)]);

        return $user;
    }

    /** Son séjour le plus récent dans `$offer` : le formulaire d'avis s'ouvre sur lui (décision 2026-12-07-avis-par-sejour). */
    private function stayOf(User $user, Offer $offer): string
    {
        return (string) Booking::query()->where('offer_id', $offer->getKey())->where('user_id', $user->getKey())->latest('id')->value('id');
    }

    private function review(User $user, Offer $offer, int|float $rating, string $comment): TestResponse
    {
        return $this->api($user, 'PUT', "/api/v1/bookings/{$this->stayOf($user, $offer)}/review", ['rating' => $rating, 'comment' => $comment]);
    }

    /** Retirer son avis, depuis son séjour (décision 2027-01-01-avis-depuis-la-reservation). */
    private function remove(User $user, Offer $offer): TestResponse
    {
        return $this->api($user, 'DELETE', "/api/v1/bookings/{$this->stayOf($user, $offer)}/review");
    }

    public function test_a_member_reviews_another_members_offer_and_sees_it_in_the_list_and_the_detail(): void
    {
        $offer = Offer::factory()->create(['status' => 'published']);
        $awa = $this->stayed($this->member('Awa'), $offer);
        $paul = $this->stayed($this->member('Paul'), $offer);

        $this->review($awa, $offer, 4, 'Très bon accueil.')->assertNoContent();
        $this->travel(1)->minutes();
        $this->review($paul, $offer, 5, "  Propre et   calme,\nje recommande.  ")->assertNoContent();

        // Pas encore publiés : ni le propriétaire ni le délai (décision 2026-12-08-avis-publie-apres-le-proprietaire).
        $this->assertSame(0, $this->api(null, 'GET', "/api/v1/offers/{$offer->getKey()}")->json('data.reviews.count'));
        // Le délai passé, la nuit les publie.
        $this->travel(Setting::reviewDays() + 1)->days();
        $this->artisan('review:refresh-summaries')->assertSuccessful();
        $item = $this->api(null, 'GET', '/api/v1/lists/offer.browse')->assertOk()->json('data.items.0');
        $this->assertSame(['average' => 4.5, 'count' => 2], $item['rating']);
        // Le commentaire reste sur la fiche, pas dans la liste (décision 2026-11-19-item-titre-saisi-details).
        $this->assertStringNotContainsString('recommande', (string) $item['highlight']);

        // La moyenne dans le titre de la section : « Avis (4,5) » (décision 2026-11-25-avis-note-dans-le-titre).
        $section = collect($this->api($awa, 'GET', "/api/v1/offers/{$offer->getKey()}")->assertOk()->json('data.sections'))->firstWhere('key', 'reviews');
        $this->assertSame('Avis (4,5)', $section['title']);
        // Dix avis servis par défaut, pour le carrousel de la fiche (décision 2026-11-25-fiche-avis-carrousel).
        $this->assertSame(10, config('offer.reviews_shown'));
        // Plusieurs avis servis, pour lire leur ordre (décision 2026-11-19-contrat-paiement-visibilite-avis).
        config(['offer.reviews_shown' => 5]);
        $reviews = $this->api($awa, 'GET', "/api/v1/offers/{$offer->getKey()}")->assertOk()->json('data.reviews');
        $this->assertSame(4.5, $reviews['average']);
        $this->assertSame(2, $reviews['count']);
        $this->assertSame('Voir tous les 2 avis', $reviews['all_label']);
        $this->assertSame(['Paul', 'Awa'], array_column($reviews['latest'], 'author'));
        // Le prénom seulement : ni nom de famille, ni e-mail.
        $this->assertSame(['id', 'author', 'author_photo', 'author_location', 'rating', 'comment', 'created_at', 'date'], array_keys($reviews['latest'][0]));
        $this->assertStringNotContainsString((string) $paul->email, json_encode($reviews, JSON_THROW_ON_ERROR));
        // « Voir tous les avis » ouvre le panneau servi (décision 2026-12-02-avis-en-panneau-servi).
        $this->assertSame(['name' => 'offer.reviews', 'title' => 'Avis'], $reviews['all_panel']);
        // À lire seulement, même encore modifiable : rien pour donner, modifier ou retirer le sien, et plus de route
        // (décision 2027-01-01-avis-depuis-la-reservation).
        $this->travelBack();
        $reviews = $this->api($awa, 'GET', "/api/v1/offers/{$offer->getKey()}")->assertOk()->json('data.reviews');
        $this->assertSame(['average', 'count', 'latest', 'all_label', 'all_panel'], array_keys($reviews));
        foreach (['PUT', 'DELETE'] as $method) {
            $this->api($awa, $method, "/api/v1/offers/{$offer->getKey()}/review", ['rating' => 1, 'comment' => 'Non.'])->assertNotFound();
        }
        $this->assertSame(2, OfferReview::query()->count());
    }

    public function test_one_review_per_member_and_offer_which_can_be_changed_or_removed(): void
    {
        $offer = Offer::factory()->create(['status' => 'published']);
        $awa = $this->stayed($this->member(), $offer);

        $this->review($awa, $offer, 2, 'Bruyant.')->assertNoContent();
        $this->review($awa, $offer, 3, 'Bruyant, mais bien situé.')->assertNoContent();

        $this->assertSame(1, OfferReview::query()->count());
        $this->assertSame(3.0, OfferReview::query()->value('rating'));
        // Au dixième (décision 2026-11-27-note-au-dixieme) : 3,2 gardé et servi tel quel ; 3,25 refusé.
        $this->review($awa, $offer, 3.2, 'Bruyant, mais bien situé.')->assertNoContent();
        $this->assertSame(3.2, OfferReview::query()->sole()->rating);
        $this->review($awa, $offer, 3.25, 'Bruyant.')->assertUnprocessable();
        $this->review($awa, $offer, 3, 'Bruyant, mais bien situé.')->assertNoContent();

        // Un avis modifié garde sa place, celle de sa date (décision 2027-01-01-avis-tries-par-leur-date).
        $this->travel(1)->minutes();
        $this->review($this->stayed($this->member('Paul'), $offer), $offer, 5, 'Parfait.')->assertNoContent();
        $this->travel(1)->minutes();
        $this->review($awa, $offer, 3, 'Bruyant le soir, mais bien situé.')->assertNoContent();
        config(['offer.reviews_shown' => 5]);
        // Publiés par l'avis du propriétaire (décision 2026-12-08-avis-publie-apres-le-proprietaire).
        foreach (Booking::query()->where('offer_id', $offer->getKey())->get() as $stay) {
            $stay->guestReview()->create(['user_id' => $offer->user_id, 'rating' => 4]);
        }
        $this->assertSame(['Paul', 'Awa'], array_column($this->api(null, 'GET', "/api/v1/offers/{$offer->getKey()}")->json('data.reviews.latest'), 'author'));
        // Ces avis du propriétaire figent ceux des membres : retirés pour la suite.
        GuestReview::query()->get()->each->delete();
        OfferReview::query()->whereNot('user_id', $awa->getKey())->delete();

        // Le formulaire, prérempli avec son avis.
        $form = $this->api($awa, 'GET', '/api/v1/forms/offer.review?record='.$this->stayOf($awa, $offer))->assertOk()->json('data');
        // De 1 à 5 au dixième, sans étoiles (décision 2026-11-27-avis-sans-etoiles).
        $this->assertSame([['min' => 1, 'max' => 5, 'step' => 0.1], false], [$form['fields'][0]['range'], $form['fields'][0]['stars']]);
        // L'offre dans la barre ; en tête, sa photo, « Modifier votre avis » et le séjour (décisions
        // 2026-12-10-avis-panneau-reservation et 2026-12-10-avis-photo-et-regle) ; dessous, jusqu'à quand il se modifie.
        // Le titre de l'offre sous la barre, plus dans le contenu (décision 2026-12-18-avis-titre-annonce-sous-la-barre).
        $this->assertSame(['Modifier votre avis', OfferCardTitle::of($offer, 'fr')[0], '', 'start'], [$form['navigation_title'], $form['navigation_subtitle'], $form['title'] ?? '', $form['title_align']]);
        // Le séjour seul, sans le titre composé (décision 2026-12-10-avis-panneaux-sans-titre-compose).
        $this->assertStringStartsWith('Séjour du ', (string) $form['subtitle']);
        $this->assertArrayHasKey('photo', $form['avatar']);
        $this->assertStringStartsWith('Vous avez jusqu’au ', str_replace("'", '’', (string) $form['description']));
        $this->assertSame(['rating', 'textarea'], array_column($form['fields'], 'type'));
        $this->assertSame(['3.0', 'Bruyant le soir, mais bien situé.'], array_column($form['fields'], 'default'));
        $this->assertSame('PUT', $form['submit']['method']);

        $this->remove($awa, $offer)->assertNoContent();
        $this->assertSame(0, OfferReview::query()->count());
        $this->assertNull($this->api(null, 'GET', '/api/v1/lists/offer.browse')->json('data.items.0.rating'));
    }

    public function test_a_review_can_be_changed_until_14_days_after_the_stay_then_only_removed(): void
    {
        // Contrat 2026-12-25-moderation-et-delai-des-avis : comptés depuis la fin du séjour, il y a deux jours ici.
        $offer = Offer::factory()->create(['status' => 'published']);
        $awa = $this->stayed($this->member(), $offer);
        $this->review($awa, $offer, 4, 'Bien.')->assertNoContent();
        $panel = fn (string $form, string $record): TestResponse => $this->api($awa, 'GET', "/api/v1/forms/{$form}?record={$record}");
        $stay = $this->stayOf($awa, $offer);

        // Le 14e jour après la fin : encore modifiable, jusqu'au soir.
        $this->travelTo(today()->addDays(12)->endOfDay());
        $action = $panel('offer.review', $stay)->assertOk()->json('data.after_submit.0');
        $this->assertSame(['Supprimer', true, ['name' => 'offer.review.delete', 'params' => ['record' => $stay], 'opens_in' => 'sheet']], [$action['label'], $action['centered'], $action['form']]);
        // Son formulaire : rien à remplir, et la suite (décision 2027-01-01-supprimer-avis-formulaire).
        $form = $panel('offer.review.delete', $stay)->assertOk()->json('data');
        $this->assertSame(['Supprimer votre avis', [], 'Supprimer', 'DELETE', "/v1/bookings/{$stay}/review", true], [$form['navigation_title'], $form['fields'], $form['submit']['label'], $form['submit']['method'], $form['submit']['endpoint'], $form['submit']['destructive']]);
        // Ni logement ni séjour : le panneau dessous les montre.
        $this->assertSame([null, null], [$form['navigation_subtitle'] ?? null, $form['subtitle'] ?? null]);
        $this->assertStringContainsString('Vous pourrez en donner un autre jusqu\'au', $form['description']);
        $this->review($awa, $offer, 5, 'Très bien.')->assertNoContent();
        $this->travelBack();

        // Au-delà : figé, il se lit ; le retirer reste possible, depuis ce panneau.
        $this->travelTo(today()->addDays(13));
        $this->assertSame('offer.review.delete', $panel('offer.review.show', $stay.'.given')->assertOk()->json('data.after_submit.0.form.name'));
        $this->assertStringContainsString('vous ne pourrez plus en donner un autre', $panel('offer.review.delete', $stay)->assertOk()->json('data.description'));
        $this->review($awa, $offer, 2, 'Finalement non.')->assertForbidden()->assertJsonPath('message', 'Le délai pour donner votre avis est passé.');
        $this->assertSame(5.0, OfferReview::query()->sole()->rating);
        $this->api($awa, 'GET', '/api/v1/forms/offer.review?record='.$this->stayOf($awa, $offer))->assertForbidden();
        $this->remove($awa, $offer)->assertNoContent();
        $this->assertSame(0, OfferReview::query()->count());
        // Sans avis, retirer n'a rien à retirer.
        $panel('offer.review.delete', $stay)->assertNotFound();
        $this->remove($awa, $offer)->assertNotFound();
        $this->travelBack();

        // Le délai se règle dans le back-office.
        Setting::query()->firstOrCreate([])->update(['review_edit_days' => 30]);
        $this->review($awa, $offer, 4, 'Bien.')->assertNoContent();
        $this->travel(20)->days();
        $this->review($awa, $offer, 3, 'Moyen.')->assertNoContent();
    }

    public function test_the_api_refuses_what_the_app_hides(): void
    {
        $owner = $this->member();
        $offer = Offer::factory()->for($owner)->create(['status' => 'published']);
        $visitor = $this->member('Paul');

        // Une demande acceptée pas encore terminée ne suffit pas, une visite terminée non plus (décision
        // 2026-12-07-avis-sejours-seulement) ; un séjour terminé, si.
        Booking::factory()->for($offer)->for($visitor)->status(BookingStatusEnum::ACCEPTED)->create(['check_in' => today()->subDay(), 'check_out' => today()->addDay()]);
        $this->review($visitor, $offer, 5, 'Parfait !')->assertForbidden()
            ->assertJsonPath('message', 'Vous pourrez donner votre avis après un séjour terminé dans ce logement.');
        Booking::factory()->for($offer)->for($visitor)->status(BookingStatusEnum::ACCEPTED)->create(['type' => 'visit', 'check_in' => today()->subDays(3), 'check_out' => null, 'guests' => null]);
        $this->review($visitor, $offer, 5, 'Parfait !')->assertForbidden();
        Booking::factory()->for($offer)->for($visitor)->status(BookingStatusEnum::ACCEPTED)->create(['check_in' => today()->subDays(5), 'check_out' => today()->subDays(2)]);
        $stay = $this->stayOf($visitor, $offer);

        // Le séjour d'un autre, même chez soi : 404 (décision 2026-12-07-avis-par-sejour).
        $this->api($owner, 'PUT', "/api/v1/bookings/{$stay}/review", ['rating' => 5, 'comment' => 'Parfait !'])->assertNotFound();
        $this->api($owner, 'GET', '/api/v1/forms/offer.review?record='.$stay)->assertNotFound();
        // Sans connexion.
        $this->api(null, 'PUT', "/api/v1/bookings/{$stay}/review", ['rating' => 5, 'comment' => 'Super'])->assertUnauthorized();
        $this->api(null, 'DELETE', "/api/v1/bookings/{$stay}/review")->assertUnauthorized();
        // Note hors de 1–5, commentaire vide ou trop long.
        $this->review($visitor, $offer, 0, 'Bof')->assertUnprocessable()->assertJsonValidationErrors('rating');
        $this->review($visitor, $offer, 6, 'Bof')->assertUnprocessable()->assertJsonValidationErrors('rating');
        $this->review($visitor, $offer, 3, '')->assertUnprocessable()->assertJsonValidationErrors('comment');
        // 500 caractères au plus (décision 2026-12-18-limites-500).
        $this->review($visitor, $offer, 3, str_repeat('a', 501))->assertUnprocessable()->assertJsonValidationErrors('comment');

        $this->assertSame(0, OfferReview::query()->count());
    }

    public function test_a_review_is_hidden_from_the_owner_until_his_own_then_both_are_locked(): void
    {
        // Décisions 2026-12-08-avis-publie-apres-le-proprietaire et 2026-12-08-avis-figes-une-fois-les-deux-donnes.
        $offer = Offer::factory()->create(['status' => 'published']);
        $awa = $this->stayed($this->member('Awa'), $offer);
        $this->review($awa, $offer, 5, 'Parfait.')->assertNoContent();
        $page = fn (?User $reader): array => $this->api($reader, 'GET', "/api/v1/offers/{$offer->getKey()}")->assertOk()->json('data.reviews');

        $stay = $this->stayOf($awa, $offer);
        $panel = fn (User $reader, string $record): array => $this->api($reader, 'GET', '/api/v1/forms/offer.review.show?record='.$record)->assertOk()->json('data');

        // Pas encore publié : ni le propriétaire ni les autres ne le lisent ; son auteur, si, et peut le retirer.
        $this->assertSame([0, []], [$page($offer->user)['count'], $page($offer->user)['latest']]);
        $this->assertSame(0, $page(null)['count']);
        $this->assertSame('Parfait.', $panel($awa, $stay.'.given')['review']['text']);
        $this->assertCount(1, $panel($awa, $stay.'.given')['after_submit']);
        // Lui seul.
        $this->api($offer->user, 'DELETE', "/api/v1/bookings/{$stay}/review")->assertNotFound();
        $this->api($this->member('Paul'), 'DELETE', "/api/v1/bookings/{$stay}/review")->assertNotFound();
        $admin = $this->member('Admin');
        $admin->assignRole(Role::findOrCreate(RoleEnum::SUPER_ADMIN->value, 'web'));
        $this->api($admin, 'DELETE', "/api/v1/bookings/{$stay}/review")->assertNotFound();
        $this->assertSame([null, 0], [$offer->fresh()->reviews_avg_rating, $offer->fresh()->reviews_count]);

        // Le propriétaire donne le sien : publié, la note de l'offre suit ; les deux figés, le retrait aussi.
        Booking::query()->findOrFail($this->stayOf($awa, $offer))->guestReview()->create(['user_id' => $offer->user_id, 'rating' => 4]);
        $this->assertSame(1, $page(null)['count']);
        $this->assertSame(['5.00', 1], [$offer->fresh()->reviews_avg_rating, $offer->fresh()->reviews_count]);
        $this->assertSame([], $panel($awa, $stay.'.given')['after_submit'] ?? []);
        $this->assertSame([], $panel($offer->user, $stay.'.received')['after_submit'] ?? []);
        $this->review($awa, $offer, 4, 'Bien.')->assertForbidden();
        $this->remove($awa, $offer)->assertForbidden();
    }

    public function test_an_unanswered_review_is_published_after_the_review_period(): void
    {
        // Sans avis du propriétaire, la nuit le publie une fois le délai passé (décision 2026-12-08-avis-publie-apres-le-proprietaire).
        $offer = Offer::factory()->create(['status' => 'published']);
        $this->review($this->stayed($this->member('Awa'), $offer), $offer, 4, 'Bien.')->assertNoContent();
        $this->assertSame(0, $offer->fresh()->reviews_count);

        $this->travel(Setting::reviewDays() + 1)->days();
        $this->artisan('review:refresh-summaries')->assertSuccessful();
        $this->assertSame(['4.00', 1], [$offer->fresh()->reviews_avg_rating, $offer->fresh()->reviews_count]);
    }

    public function test_each_stay_gets_its_own_review(): void
    {
        // Décision 2026-12-07-avis-par-sejour : un avis par séjour, comme sur les plateformes de location.
        $offer = Offer::factory()->create(['status' => 'published']);
        $awa = $this->member('Awa');
        $first = Booking::factory()->for($offer)->for($awa)->status(BookingStatusEnum::COMPLETED)->create(['check_in' => today()->subDays(12), 'check_out' => today()->subDays(9)]);
        $second = Booking::factory()->for($offer)->for($awa)->status(BookingStatusEnum::COMPLETED)->create(['check_in' => today()->subDays(6), 'check_out' => today()->subDays(3)]);

        // Par le séjour : chacun son avis.
        $this->api($awa, 'PUT', "/api/v1/bookings/{$first->getKey()}/review", ['rating' => 4, 'comment' => 'Bien.'])->assertNoContent();
        $this->api($awa, 'PUT', "/api/v1/bookings/{$second->getKey()}/review", ['rating' => 5, 'comment' => 'Encore mieux.'])->assertNoContent();
        $this->assertSame([4.0, 5.0], OfferReview::query()->orderBy('booking_id')->pluck('rating')->all());
        // Chacun se retire à part, même celui du plus ancien ; redonné, le panneau repart d'un avis vide entre les deux.
        $this->api($awa, 'DELETE', "/api/v1/bookings/{$first->getKey()}/review")->assertNoContent();
        $this->assertSame([5.0], OfferReview::query()->pluck('rating')->all());
        $form = $this->api($awa, 'GET', '/api/v1/forms/offer.review?record='.$first->getKey())->assertOk()->json('data');
        $this->assertSame(['Donner votre avis', []], [$form['navigation_title'], $form['after_submit'] ?? []]);
        $this->api($awa, 'PUT', "/api/v1/bookings/{$first->getKey()}/review", ['rating' => 4, 'comment' => 'Bien.'])->assertNoContent();
        // Ni donné ni modifié, un avis n'écrit dans une conversation (contrat 2026-12-09-avis-sans-conversation).
        $this->api($awa, 'PUT', "/api/v1/bookings/{$first->getKey()}/review", ['rating' => 3, 'comment' => 'Bien.'])->assertNoContent();
        $this->assertSame(0, Conversation::query()->count());
        $this->api($awa, 'PUT', "/api/v1/bookings/{$first->getKey()}/review", ['rating' => 4, 'comment' => 'Bien.'])->assertNoContent();
        // Publiés une fois le délai passé (décision 2026-12-08-avis-publie-apres-le-proprietaire).
        $this->assertSame(0, $this->api(null, 'GET', "/api/v1/offers/{$offer->getKey()}")->json('data.reviews.count'));
        $this->travel(Setting::reviewDays() + 1)->days();
        $this->assertSame(2, $this->api(null, 'GET', "/api/v1/offers/{$offer->getKey()}")->json('data.reviews.count'));
        $this->travelBack();

        // Le formulaire d'un séjour se préremplit avec son avis ; le séjour d'un autre : 404.
        $form = $this->api($awa, 'GET', '/api/v1/forms/offer.review?record='.$first->getKey())->assertOk()->json('data');
        $this->assertSame(['4.0', '/v1/bookings/'.$first->getKey().'/review'], [$form['fields'][0]['default'], $form['submit']['endpoint']]);
        $this->api($this->member('Paul'), 'PUT', "/api/v1/bookings/{$first->getKey()}/review", ['rating' => 1, 'comment' => 'Non.'])->assertNotFound();
    }

    public function test_a_stay_is_reviewed_from_its_booking_whatever_became_of_the_offer(): void
    {
        $member = $this->member();
        $senegal = Country::factory()->create(['code' => 'SN']);

        foreach ([
            Offer::factory()->create(['status' => 'draft']),
            Offer::factory()->create(['status' => 'archived']),
            Offer::factory()->create(['status' => 'published', 'country_id' => $senegal->getKey()]),
        ] as $offer) {
            $this->stayed($member, $offer);
            // Contrat 2026-12-23-supprimer-ou-archiver-une-annonce.
            $stay = $this->stayOf($member, $offer);
            $this->api($member, 'GET', '/api/v1/forms/offer.review?record='.$stay)->assertOk();
            $this->api($member, 'PUT', "/api/v1/bookings/{$stay}/review", ['rating' => 4, 'comment' => 'Bien.'])->assertNoContent();
        }

        $this->assertSame(3, OfferReview::query()->count());
    }

    public function test_reviews_of_an_archived_offer_are_shown_nowhere(): void
    {
        $owner = $this->member();
        $offer = Offer::factory()->for($owner)->create(['status' => 'published']);
        OfferReview::factory()->forOffer($offer)->create(['rating' => 5, 'comment' => 'Super']);
        $offer->update(['status' => 'archived']);

        $this->assertNull($this->api($owner, 'GET', "/api/v1/offers/{$offer->getKey()}")->assertOk()->json('data.reviews'));
        $item = $this->api($owner, 'GET', '/api/v1/lists/offer.mine')->assertOk()->json('data.items.0');
        $this->assertNull($item['rating']);
        $this->assertStringNotContainsString('Super', (string) $item['highlight']);
    }

    public function test_an_offer_without_review_shows_no_rating_and_the_detail_lists_5_at_most(): void
    {
        $quiet = Offer::factory()->create(['status' => 'published']);
        $busy = Offer::factory()->create(['status' => 'published']);
        OfferReview::factory()->count(7)->forOffer($busy)->create();

        $items = array_column($this->api(null, 'GET', '/api/v1/lists/offer.browse')->json('data.items'), null, 'id');
        $this->assertNull($items[(string) $quiet->getKey()]['rating']);
        $this->assertSame(7, $items[(string) $busy->getKey()]['rating']['count']);

        // Un seul avis servi par défaut ; le nombre vient de la configuration (décision 2026-11-19-contrat-paiement-visibilite-avis).
        config(['offer.reviews_shown' => 3]);
        $this->assertCount(3, $this->api(null, 'GET', "/api/v1/offers/{$busy->getKey()}")->json('data.reviews.latest'));
        config(['offer.reviews_shown' => 1]);
        $reviews = $this->api(null, 'GET', "/api/v1/offers/{$busy->getKey()}")->json('data.reviews');
        $this->assertCount(1, $reviews['latest']);
        $this->assertSame(['average' => null, 'count' => 0, 'latest' => []], array_intersect_key(
            $this->api(null, 'GET', "/api/v1/offers/{$quiet->getKey()}")->json('data.reviews'),
            ['average' => 1, 'count' => 1, 'latest' => 1],
        ));
    }

    public function test_the_button_to_all_reviews_is_singular_for_one_review(): void
    {
        // Décision 2026-12-29-voir-l-avis.
        config(['app.supported_locales' => ['fr', 'en', 'de']]);
        $offer = Offer::factory()->create(['status' => 'published']);
        $labels = fn (): array => array_map(fn (string $locale): ?string => $this->withHeaders(['Accept-Language' => $locale, 'X-Country' => 'CM'])->getJson("/api/v1/offers/{$offer->getKey()}")->assertOk()->json('data.reviews.all_label'), ['fr', 'en', 'de']);

        $this->assertSame([null, null, null], $labels());
        OfferReview::factory()->forOffer($offer)->create();
        $this->assertSame(["Voir l'avis", 'See the review', 'Bewertung ansehen'], $labels());
        OfferReview::factory()->forOffer($offer)->count(2)->create();
        $this->assertSame(['Voir tous les 3 avis', 'See all 3 reviews', 'Alle 3 Bewertungen ansehen'], $labels());
    }

    public function test_all_reviews_of_a_published_offer_are_listed_by_pages_newest_first(): void
    {
        // Décision 2026-11-19-nuit-tous-les-avis.
        $offer = Offer::factory()->create(['status' => 'published']);
        foreach (range(1, 23) as $index) {
            OfferReview::factory()->forOffer($offer)->for(User::factory()->create(['name' => "Auteur {$index}", 'first_name' => "Auteur {$index}"]))
                ->create(['rating' => 4, 'comment' => "Avis {$index}", 'created_at' => now()->subMinutes(100 - $index)]);
        }
        // Modifié depuis, il garde sa place : celle de la date affichée (décision 2027-01-01-avis-tries-par-leur-date).
        OfferReview::query()->where('comment', 'Avis 1')->toBase()->update(['updated_at' => now()->addMinute()]);

        $first = $this->api(null, 'GET', "/api/v1/offers/{$offer->getKey()}/reviews")->assertOk()->json('data');
        $this->assertCount(20, $first['items']);
        $this->assertSame(['id', 'author', 'author_photo', 'author_location', 'rating', 'comment', 'created_at', 'date'], array_keys($first['items'][0]));
        $this->assertSame(['Auteur 23', 'Avis 23'], [$first['items'][0]['author'], $first['items'][0]['comment']]);
        $this->assertNotNull($first['next_cursor']);
        // Le titre « Avis (4,0) » et « 23 avis » avant la liste (décision 2026-11-25-liste-avis-titre-nombre).
        $this->assertSame('Avis (4,0)', $first['title']);
        $this->assertSame('23 avis', $first['heading']);

        $second = $this->api(null, 'GET', "/api/v1/offers/{$offer->getKey()}/reviews?cursor={$first['next_cursor']}")->assertOk()->json('data');
        $this->assertSame(['Avis 3', 'Avis 2', 'Avis 1'], array_column($second['items'], 'comment'));
        $this->assertNull($second['next_cursor']);

        // Les 5 de la fiche ont la même forme que la liste.
        $latest = $this->api(null, 'GET', "/api/v1/offers/{$offer->getKey()}")->json('data.reviews.latest');
        $this->assertSame($first['items'][0], $latest[0]);
    }

    public function test_an_offer_that_is_not_published_has_no_review_list(): void
    {
        $draft = Offer::factory()->create(['status' => 'draft']);
        OfferReview::factory()->forOffer($draft)->create();

        $this->api(null, 'GET', "/api/v1/offers/{$draft->getKey()}/reviews")->assertNotFound();
        // Même pour son propriétaire, qui voit pourtant la fiche de son brouillon.
        $this->api($draft->user, 'GET', "/api/v1/offers/{$draft->getKey()}/reviews")->assertNotFound();
    }

    public function test_the_offer_keeps_its_average_and_count_up_to_date(): void
    {
        // Décision 2026-11-25-accueil-a-grande-echelle : enregistrés sur l'offre, recalculés à chaque avis.
        $offer = Offer::factory()->create(['status' => 'published']);
        $this->assertSame([null, 0], [$offer->fresh()->reviews_avg_rating, $offer->fresh()->reviews_count]);

        $first = OfferReview::factory()->forOffer($offer)->create(['rating' => 5]);
        OfferReview::factory()->forOffer($offer)->create(['rating' => 4]);
        $this->assertSame(['4.50', 2], [$offer->fresh()->reviews_avg_rating, $offer->fresh()->reviews_count]);

        $first->update(['rating' => 2]);
        $this->assertSame('3.00', $offer->fresh()->reviews_avg_rating);

        $first->delete();
        $this->assertSame(['4.00', 1], [$offer->fresh()->reviews_avg_rating, $offer->fresh()->reviews_count]);
    }

    public function test_my_offers_show_a_single_star_and_the_browse_list_five(): void
    {
        // Décision 2026-12-04-note-une-etoile : dans « Mon espace », une seule étoile, la note et le nombre d'avis, comme
        // les autres pastilles ; à l'accueil, les cinq étoiles.
        $owner = $this->member();
        $offer = Offer::factory()->for($owner)->create(['status' => 'published']);
        OfferReview::factory()->count(2)->forOffer($offer)->create(['rating' => 4]);

        $mine = collect($this->api($owner, 'GET', '/api/v1/lists/offer.mine')->json('data.items'))->firstWhere('id', (string) $offer->getKey());
        $this->assertEquals(['average' => 4, 'count' => 2, 'show_count' => true, 'single_star' => true], $mine['rating']);
        $browse = collect($this->api(null, 'GET', '/api/v1/lists/offer.browse')->json('data.items'))->firstWhere('id', (string) $offer->getKey());
        $this->assertArrayNotHasKey('single_star', $browse['rating']);
    }
}
