<?php

namespace Modules\Offer\Tests\Feature\Api;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Modules\Auth\Enums\MemberReportReasonEnum;
use Modules\Auth\Models\MemberBlock;
use Modules\Auth\Models\MemberMeasure;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;
use Modules\Auth\Notifications\MemberReportUpdated;
use Modules\Auth\Services\MemberReportThreadService;
use Modules\Auth\Support\PrivacySettings;
use Modules\Conversation\Notifications\MessageReceived;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Forms\ReviewReportForm;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\GuestReview;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferReview;
use Modules\Offer\Models\OfferReviewReply;
use Modules\Offer\Services\ReviewModerationService;
use Tests\TestCase;

/** Signaler un avis ou la réponse d'un annonceur (contrat 2027-01-01-signaler-un-avis). */
class ReviewReportApiTest extends TestCase
{
    use RefreshDatabase;

    private User $host;

    private User $guest;

    private Offer $offer;

    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
        Country::factory()->create(['code' => 'CM', 'currency' => 'XAF', 'name' => ['fr' => 'Cameroun', 'en' => 'Cameroon']]);
        $this->seed(OfferDatabaseSeeder::class);
        Setting::current()->update(['partner_notify_user_id' => User::factory()->create(['locale' => 'fr'])->getKey()]);
        $this->host = User::factory()->create(['locale' => 'fr', 'name' => 'hote', 'email_verified_at' => now()]);
        $this->guest = User::factory()->create(['locale' => 'fr', 'name' => 'voyageur', 'email_verified_at' => now()]);
        $this->offer = Offer::factory()->for($this->host, 'user')->create(['status' => 'published', 'title' => ['fr' => 'Studio'], 'details' => ['property_type' => 'studio', 'rental_type' => 'furnished']]);
        Notification::fake();
    }

    private function api(?User $user, string $method, string $uri, array $data = []): TestResponse
    {
        $this->app['auth']->forgetGuards();
        $this->flushHeaders();
        MemberBlock::forget();
        $request = $user === null ? $this : $this->withToken($user->createToken('iPhone')->plainTextToken);

        return $request->withHeaders(['X-Country' => 'CM', 'Accept-Language' => $user?->locale ?? 'fr'])->json($method, '/api/v1'.$uri, $data);
    }

    /** L'avis du client sur un séjour fini il y a `$days` jours : public après 14. */
    private function review(int $days = 20, ?User $guest = null): OfferReview
    {
        $guest ??= $this->guest;
        $stay = Booking::factory()->for($guest)->for($this->offer)->status(BookingStatusEnum::COMPLETED)
            ->create(['check_in' => today()->subDays($days + 3), 'check_out' => today()->subDays($days)]);

        return OfferReview::query()->create(['booking_id' => $stay->getKey(), 'user_id' => $guest->getKey(), 'rating' => 2, 'comment' => 'Bruyant.']);
    }

    private function guestReview(OfferReview $review): GuestReview
    {
        return GuestReview::query()->create(['booking_id' => $review->booking_id, 'user_id' => $this->host->getKey(), 'rating' => 3, 'comment' => 'Arrivé tard.']);
    }

    private function reply(OfferReview $review): OfferReviewReply
    {
        return OfferReviewReply::query()->create(['offer_review_id' => $review->getKey(), 'user_id' => $this->host->getKey(), 'comment' => 'Menteur.']);
    }

    private function send(?User $reporter, string $type, int $id, array $data = ['reason' => 'false_info', 'message' => "Il n'a jamais dormi ici."]): TestResponse
    {
        return $this->api($reporter, 'POST', "/reviews/{$type}/{$id}/report", $data);
    }

    private function panel(User $reader, OfferReview $review, string $view): array
    {
        return $this->api($reader, 'GET', "/forms/offer.review.show?record={$review->booking_id}.{$view}")->assertOk()->json('data');
    }

    /** @return list<array<string, mixed>> */
    private function listed(?User $reader): array
    {
        return $this->api($reader, 'GET', '/lists/offer.reviews?'.http_build_query(['filter' => ['offer' => $this->offer->getKey()]]))->assertOk()->json('data.items');
    }

    public function test_the_advertiser_reports_a_review_once_and_follows_it(): void
    {
        $review = $this->review();
        $panel = $this->panel($this->host, $review, 'received');
        $flag = $panel['review']['action'];
        $this->assertSame(["Signaler l'avis", ['form' => 'offer.review.report', 'record' => 'offer_review.'.$review->getKey()], 'sheet', 'flag'], [$flag['label'], $flag['form'], $flag['opens_in'], $flag['icon']['ios']]);
        // À hauteur maximale, son auteur en tête.
        $this->assertSame([false, 'voyageur', 2.0], [$panel['fit_content'], $panel['avatar']['name'], (float) $panel['review']['rating']]);

        $form = $this->api($this->host, 'GET', '/forms/offer.review.report?record=offer_review.'.$review->getKey())->assertOk()->json('data');
        $this->assertSame(['Signaler un avis', 'voyageur', true, ['reported', 'reason', 'message'], 'Bruyant.', true, false, false], [$form['navigation_title'], $form['navigation_subtitle'], $form['fit_content'], array_column($form['fields'], 'name'), $form['fields'][0]['default'], $form['fields'][0]['readonly'], isset($form['review']), isset($form['avatar'])]);
        $this->assertStringContainsString("Un avis négatif n'est pas retiré pour cette raison.", $form['description']);
        $this->assertNull($form['footer_action']);
        $this->assertSame(['inappropriate', 'false_info', 'other'], array_column($form['fields'][1]['options'], 'value'));
        foreach (['behavior', 'fraud'] as $reason) {
            $this->send($this->host, 'offer_review', $review->getKey(), ['reason' => $reason, 'message' => 'Non.'])->assertUnprocessable()->assertJsonValidationErrors(['reason']);
        }
        $this->assertSame(['POST', '/v1/reviews/offer_review/'.$review->getKey().'/report', 'close'], [$form['submit']['method'], $form['submit']['endpoint'], $form['submit']['success']['action']]);

        $this->send($this->host, 'offer_review', $review->getKey(), [])->assertUnprocessable()->assertJsonValidationErrors(['reason', 'message']);
        $rating = (float) $this->offer->fresh()->reviews_avg_rating;
        $this->send($this->host, 'offer_review', $review->getKey())->assertNoContent();
        $report = MemberReport::query()->sole();
        $this->assertSame([(int) $this->guest->getKey(), 'offer_review', (int) $review->getKey(), (int) $review->booking_id, 2.0, 'Bruyant.', null], [(int) $report->reported_id, $report->review_type, (int) $report->review_id, (int) $report->booking_id, $report->review_rating, $report->review_text, $report->offer_id]);
        $this->send($this->host, 'offer_review', $review->getKey())->assertUnprocessable()->assertJsonValidationErrors(['reason' => 'Vous avez déjà signalé cet avis.']);
        $this->assertSame(1, MemberReport::query()->count());

        // L'avis ne change pas, son auteur ne reçoit rien ; l'équipe est avertie.
        $this->assertSame([$rating, 1], [(float) $this->offer->fresh()->reviews_avg_rating, count($this->listed(null))]);
        Notification::assertNothingSentTo($this->guest);
        Notification::assertSentTo(MemberReport::team($report->countryId()), MessageReceived::class);

        // Ensuite : « Mon signalement », dans un panneau, qui mène à son fil (décision 2027-01-01-mon-signalement-en-panneau).
        $flag = $this->panel($this->host, $review, 'received')['review']['action'];
        $this->assertSame(['Voir mon signalement', ['form' => 'offer.review.report', 'record' => 'offer_review.'.$review->getKey()], 'sheet', 'flag.fill'], [$flag['label'], $flag['form'], $flag['opens_in'], $flag['icon']['ios']]);
        $again = $this->api($this->host, 'GET', '/forms/offer.review.report?record=offer_review.'.$review->getKey())->json('data');
        $this->assertSame(['Mon signalement', 'voyageur', null, null, true], [$again['navigation_title'], $again['navigation_subtitle'], $again['description'], $again['notice'], $again['submit']['hidden']]);
        $this->assertSame([['status', 'En cours', true], ['reported', 'Bruyant.', true], ['reason', 'Informations fausses', true], ['message', "Il n'a jamais dormi ici.", true]], array_map(fn (array $field): array => [$field['name'], $field['default'], $field['readonly']], $again['fields']));
        $this->assertSame(['Ouvrir la discussion', $report->threadLink(), 'page'], [$again['footer_action']['label'], $again['footer_action']['link'], $again['footer_action']['opens_in']]);
        // Traité : son statut et la phrase de son fil, jamais la mesure ; le texte tel qu'il l'a signalé.
        $review->forceFill(['comment' => 'Changé.'])->save();
        $report->forceFill(['handled_at' => now(), 'note' => 'Interne.'])->save();
        $handled = $this->api($this->host, 'GET', '/forms/offer.review.report?record=offer_review.'.$review->getKey())->json('data');
        $this->assertSame(['Traité', 'Bruyant.', __('auth::report.thread.handled_text', [], 'fr')], [$handled['fields'][0]['default'], $handled['fields'][1]['default'], $handled['description']]);
        $this->assertStringNotContainsString('Interne.', (string) json_encode($handled));
        $this->assertSame('Avis de voyageur', $this->api($this->host, 'GET', '/lists/auth.reports')->assertOk()->json('data.items.0.title'));
        $this->api($this->host, 'GET', $report->threadLink())->assertOk()->assertJsonPath('data.type_label', 'voyageur')->assertJsonPath('data.title', 'Signalement · Avis · Informations fausses');

        // Signaler l'avis n'empêche pas de signaler le membre, ni l'inverse.
        $this->api($this->host, 'POST', "/members/{$this->guest->getKey()}/report", ['reason' => 'behavior', 'message' => 'Insultes.'])->assertNoContent();
        $this->assertSame(2, MemberReport::query()->count());
    }

    public function test_the_client_reports_the_advertisers_review_and_reply(): void
    {
        $review = $this->review();
        $given = $this->guestReview($review);
        $reply = $this->reply($review);

        $this->assertSame('guest_review.'.$given->getKey(), $this->panel($this->guest, $review, 'received')['review']['action']['form']['record']);
        // Son propre avis : pas de drapeau sur lui, un sur la réponse.
        $mine = $this->panel($this->guest, $review, 'given')['review'];
        $this->assertSame([null, 'Signaler la réponse', 'review_reply.'.$reply->getKey()], [$mine['action'], $mine['reply']['action']['label'], $mine['reply']['action']['form']['record']]);
        $form = $this->api($this->guest, 'GET', '/forms/offer.review.report?record=review_reply.'.$reply->getKey())->assertOk()->json('data');
        $this->assertSame(['Signaler une réponse', 'hote', 'Menteur.', false], [$form['navigation_title'], $form['navigation_subtitle'], $form['fields'][0]['default'], isset($form['review'])]);

        $this->send($this->guest, 'guest_review', $given->getKey())->assertNoContent();
        $this->send($this->guest, 'review_reply', $reply->getKey())->assertNoContent();
        $this->assertSame([[3.0, 'Arrivé tard.'], [null, 'Menteur.']], MemberReport::query()->orderBy('id')->get()->map(fn (MemberReport $report): array => [$report->review_rating, $report->review_text])->all());
        $this->assertSame([(int) $this->host->getKey()], MemberReport::query()->distinct()->pluck('reported_id')->map(intval(...))->all());
        $this->assertSame('Voir mon signalement (réponse)', $this->panel($this->guest, $review, 'given')['review']['reply']['action']['label']);
        // L'annonceur ne signale ni son avis ni sa réponse.
        $this->assertNull($this->panel($this->host, $review, 'given')['review']['action']);
        $this->send($this->host, 'guest_review', $given->getKey())->assertNotFound();
        $this->send($this->host, 'review_reply', $reply->getKey())->assertNotFound();
    }

    public function test_only_who_reads_a_public_review_reports_it(): void
    {
        $other = User::factory()->create(['locale' => 'fr']);
        $fresh = $this->review(days: 2);
        $this->send($this->host, 'offer_review', $fresh->getKey())->assertNotFound();
        $this->api($this->host, 'GET', '/forms/offer.review.report?record=offer_review.'.$fresh->getKey())->assertNotFound();

        $review = $this->review();
        $this->send(null, 'offer_review', $review->getKey())->assertUnauthorized();
        $this->send($this->guest, 'offer_review', $review->getKey())->assertNotFound();
        $this->send($other, 'offer_review', 999999)->assertNotFound();
        $this->send($other, 'booking', $review->getKey())->assertNotFound();
        foreach (['offer_review', 'offer_review.', 'x.1', 'offer_review.1.2'] as $record) {
            $this->api($other, 'GET', '/forms/offer.review.report?record='.$record)->assertNotFound();
        }

        // Ni son annonce ni la page de l'annonceur ne s'ouvrent : il ne lit pas cet avis.
        $this->offer->update(['status' => 'draft']);
        $this->host->forceFill(['privacy_settings' => [PrivacySettings::VISIBILITY => PrivacySettings::CONNECTIONS]])->save();
        $this->send($other, 'offer_review', $review->getKey())->assertNotFound();
        $this->offer->update(['status' => 'published']);
        // Supprimée, elle reste « publiée » en base, mais ne s'ouvre plus.
        $this->offer->delete();
        $this->send($other, 'offer_review', $review->getKey())->assertNotFound();
        $this->offer->restore();
        $this->send($other, 'offer_review', $review->getKey())->assertNoContent();

        // Retiré par l'équipe : plus rien à signaler, ni l'avis ni sa réponse.
        $reply = $this->reply($review);
        app(ReviewModerationService::class)->remove($review, MemberReportReasonEnum::OTHER, null, null);
        $this->send($this->host, 'offer_review', $review->getKey())->assertNotFound();
        $this->send($other, 'review_reply', $reply->getKey())->assertNotFound();
    }

    public function test_the_lists_offer_it_with_a_flag_without_a_query_per_review(): void
    {
        $review = $this->review();
        $reply = $this->reply($review);
        $other = User::factory()->create(['locale' => 'fr']);
        // Un drapeau à droite de l'avis, un autre à droite de la réponse ; plus de menu.
        $labels = function (?User $reader): array {
            $item = $this->listed($reader)[0];
            $this->assertSame([], $item['actions'] ?? []);

            return array_column(array_filter([$item['quote_action'] ?? null, $item['reply']['action'] ?? null]), 'label');
        };

        $this->assertSame([], $labels(null));
        $this->assertSame(["Signaler l'avis", 'Signaler la réponse'], $labels($other));
        $this->assertSame(['Signaler la réponse'], $labels($this->guest));
        $this->assertSame(["Signaler l'avis"], $labels($this->host));
        $this->assertSame(['flag', 'default', 'sheet'], [($flag = $this->listed($other)[0]['quote_action'])['icon']['ios'], $flag['style'], $flag['opens_in']]);
        $this->send($other, 'offer_review', $review->getKey())->assertNoContent();
        $this->send($other, 'review_reply', $reply->getKey())->assertNoContent();
        $this->assertSame(['flag.fill', 'primary', 'sheet'], [($flag = $this->listed($other)[0]['quote_action'])['icon']['ios'], $flag['style'], $flag['opens_in']]);
        $this->assertSame(['Voir mon signalement', 'Voir mon signalement (réponse)'], $labels($other));
        // Un autre compte ne voit rien de ce signalement.
        $this->assertSame(["Signaler l'avis"], $labels($this->host));

        $count = function () use ($other): int {
            DB::enableQueryLog();
            DB::flushQueryLog();
            $this->listed($other);

            return tap(count(DB::getQueryLog()), fn () => DB::disableQueryLog());
        };
        $one = $count();
        foreach (range(1, 4) as $i) {
            $more = $this->review(guest: User::factory()->create(['locale' => 'fr']));
            $this->reply($more);
            $this->send($other, 'offer_review', $more->getKey())->assertNoContent();
        }
        $this->assertLessThanOrEqual($one + 2, $count());

        // Sur la page d'un membre, l'avis d'un annonceur.
        $given = $this->guestReview($review);
        $items = $this->api($other, 'GET', '/lists/offer.member.client_reviews?'.http_build_query(['filter' => ['member' => $this->guest->getKey()]]))->assertOk()->json('data.items');
        $this->assertSame('guest_review.'.$given->getKey(), $items[0]['quote_action']['form']['record']);
    }

    public function test_a_card_of_the_listing_dates_a_review_like_the_list(): void
    {
        $this->review();
        $card = $this->api(null, 'GET', '/offers/'.$this->offer->getKey())->assertOk()->json('data.reviews.latest.0.date');

        $this->assertNotNull($card);
        $this->assertSame($this->listed(null)[0]['date_text'], $card);
    }

    public function test_the_thread_opens_the_reported_review_until_it_is_removed(): void
    {
        $review = $this->review();
        $reply = $this->reply($review);
        $this->send($this->host, 'offer_review', $review->getKey())->assertNoContent();
        $this->send($this->guest, 'review_reply', $reply->getKey())->assertNoContent();
        [$ofReview, $ofReply] = MemberReport::query()->orderBy('id')->get()->all();
        $menu = fn (User $reader, MemberReport $report): array => $this->api($reader, 'GET', $report->threadLink())->assertOk()->json('data.menu');

        $entry = $menu($this->host, $ofReview)[0];
        $this->assertSame(["Voir l'avis", '/forms/offer.review.read?record=offer_review.'.$review->getKey(), 'sheet'], [$entry['label'], $entry['link'], $entry['opens_in']]);
        $shown = $this->api($this->host, 'GET', $entry['link'])->assertOk()->json('data');
        $this->assertSame(['Avis', 'Studio', true, true, []], [$shown['navigation_title'], $shown['navigation_subtitle'], $shown['fit_content'], $shown['submit']['hidden'], $shown['fields']]);
        $this->assertSame(['voyageur', 'Bruyant.', 'Menteur.'], [$shown['avatar']['name'], $shown['review']['text'], $shown['review']['reply']['text']]);

        // Une réponse signalée : son avis, elle dessous.
        $this->api($this->guest, 'GET', $ofReply->threadLink())->assertJsonPath('data.title', 'Signalement · Réponse avis · Informations fausses')->assertJsonPath('data.type_label', 'hote');
        $this->assertSame(['Bruyant.', 'Menteur.'], array_values(array_filter([($read = $this->api($this->guest, 'GET', $menu($this->guest, $ofReply)[0]['link'])->assertOk()->json('data.review'))['text'], $read['reply']['text']])));
        // L'avis et la réponse, sans la personne : ce n'est pas elle qui est signalée.
        $this->assertNull($this->api($this->guest, 'GET', $menu($this->guest, $ofReply)[0]['link'])->json('data.avatar'));

        // Qui ne le lit pas : 404 ; retiré ou supprimé : plus d'entrée, et plus rien à lire.
        $this->api($this->guest, 'GET', $entry['link'])->assertNotFound();
        $this->api(null, 'GET', $entry['link'])->assertUnauthorized();
        $this->api($this->host, 'DELETE', "/bookings/{$review->booking_id}/review-reply")->assertNoContent();
        $this->assertSame([], $menu($this->guest, $ofReply));
        app(ReviewModerationService::class)->remove($review->fresh(), MemberReportReasonEnum::OTHER, null, null);
        $this->assertSame([], $menu($this->host, $ofReview));
        $this->api($this->host, 'GET', $entry['link'])->assertNotFound();
    }

    public function test_the_guest_reads_the_advertiser_s_review_under_the_listing_photo(): void
    {
        $given = $this->guestReview($this->review());
        $this->send($this->guest, 'guest_review', $given->getKey())->assertNoContent();

        $menu = $this->api($this->guest, 'GET', MemberReport::query()->sole()->threadLink())->assertOk()->json('data.menu');
        $shown = $this->api($this->guest, 'GET', $menu[0]['link'])->assertOk()->json('data');

        // Comme « Avis de l'annonceur » (décision 2027-01-01-avis-de-l-annonceur-photo-du-logement).
        $this->assertSame(['', 'rounded', 'Studio', 'Arrivé tard.'], [$shown['avatar']['name'], $shown['avatar']['shape'], $shown['navigation_subtitle'], $shown['review']['text']]);
    }

    public function test_another_member_does_not_learn_where_a_guest_stayed(): void
    {
        $given = $this->guestReview($this->review());
        $other = User::factory()->create(['locale' => 'fr']);
        // Signalé depuis la page du client, puis « Voir l'avis » dans son fil.
        $this->send($other, 'guest_review', $given->getKey())->assertNoContent();
        $thread = $this->api($other, 'GET', MemberReport::query()->sole()->threadLink())->assertOk();
        $read = $this->api($other, 'GET', $thread->json('data.menu.0.link'))->assertOk();

        $this->assertSame(['Arrivé tard.', 'hote'], [$read->json('data.review.text'), $read->json('data.avatar.name')]);
        $this->assertSame([null, null], [$read->json('data.navigation_subtitle'), $read->json('data.subtitle')]);
        foreach ([$thread, $read] as $response) {
            $this->assertStringNotContainsString('Studio', (string) $response->getContent());
            $this->assertStringNotContainsString('Séjour du', json_encode($response->json(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
        }
    }

    public function test_only_the_two_of_the_stay_read_its_dates(): void
    {
        $review = $this->review();
        $stay = fn (User $reader): ?string => $this->api($reader, 'GET', '/forms/offer.review.read?record=offer_review.'.$review->getKey())->assertOk()->json('data.subtitle');

        $this->assertStringStartsWith('Séjour du', (string) $stay($this->host));
        // Sa ligne de profil, comme dans l'avis ouvert ; pour un tiers, seulement s'il peut voir ce profil.
        $line = fn (User $reader): ?string => $this->api($reader, 'GET', '/forms/offer.review.read?record=offer_review.'.$review->getKey())->assertOk()->json('data.avatar.subtitle');
        $this->assertNotEmpty($line($this->host));
        $this->assertSame($this->panel($this->host, $review, 'received')['avatar']['subtitle'], $line($this->host));
        $other = User::factory()->create(['locale' => 'fr']);
        $this->assertSame($line($this->host), $line($other));
        foreach ([[$other, $this->guest], [$this->guest, $other]] as [$blocker, $blocked]) {
            $block = MemberBlock::query()->create(['blocker_id' => $blocker->getKey(), 'blocked_id' => $blocked->getKey()]);
            $this->assertNull($line($other));
            $block->delete();
        }
        $this->assertNotEmpty($line($other));
        Gate::before(fn (User $user, string $ability): ?bool => $ability === 'viewMember' ? false : null);
        $this->assertNull($line($other));
        $this->assertNotEmpty($line($this->host));
        // Un autre membre lit l'avis sur l'annonce, qui ne dit pas quand son auteur y était.
        $this->assertNull($stay(User::factory()->create(['locale' => 'fr'])));
    }

    public function test_the_reported_text_stays_when_the_reply_changes_or_goes(): void
    {
        $review = $this->review();
        $reply = $this->reply($review);
        $this->send($this->guest, 'review_reply', $reply->getKey())->assertNoContent();
        $this->api($this->host, 'DELETE', "/bookings/{$review->booking_id}/review-reply")->assertNoContent();

        $report = MemberReport::query()->sole();
        $this->assertSame(['Menteur.', 'Réponse de hote', true], [$report->review_text, $report->subjectName(), $report->getRelationValue('review')->trashed()]);
        // Chargés ensemble, comme au back-office : les mêmes.
        $this->assertTrue(MemberReport::query()->with('review')->sole()->getRelationValue('review')->is($reply));
        app(MemberReportThreadService::class)->handled($report);
        Notification::assertSentTo($this->guest, MemberReportUpdated::class, fn (MemberReportUpdated $mail): bool => $mail->toMail($this->guest)->subject === 'Votre signalement : Réponse de hote');
        $this->assertSame(0, MemberMeasure::query()->count());
    }

    public function test_reported_in_english_and_german(): void
    {
        $review = $this->review();
        foreach (['en' => 'Report a review', 'de' => 'Bewertung melden'] as $locale => $title) {
            app()->setLocale($locale);
            $form = (new ReviewReportForm($this->host))->forRecord('offer_review.'.$review->getKey());
            $this->assertSame([$title, 'voyageur'], [$form->navigationTitle(), $form->navigationSubtitle()]);
            $this->assertStringNotContainsString('offer::', (string) $form->description());
        }
    }
}
