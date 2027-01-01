<?php

namespace Modules\Offer\Tests\Feature\Api;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Modules\Auth\Enums\MemberReportReasonEnum;
use Modules\Auth\Models\MemberBlock;
use Modules\Auth\Models\MemberMeasure;
use Modules\Auth\Models\User;
use Modules\Auth\Notifications\MemberNotice;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\GuestReview;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferReview;
use Modules\Offer\Models\OfferReviewReply;
use Modules\Offer\Notifications\ReviewReplied;
use Modules\Offer\Services\ReviewModerationService;
use Tests\TestCase;

/** L'annonceur répond publiquement à l'avis d'un client (contrat 2026-12-29-repondre-publiquement-a-un-avis). */
class ReviewReplyApiTest extends TestCase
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

    private function answer(OfferReview $review, string $text = 'Les travaux sont finis.', ?User $by = null): TestResponse
    {
        return $this->api($by ?? $this->host, 'PUT', "/bookings/{$review->booking_id}/review-reply", ['reply' => $text]);
    }

    private function panel(User $reader, OfferReview $review, string $view): TestResponse
    {
        return $this->api($reader, 'GET', "/forms/offer.review.show?record={$review->booking_id}.{$view}");
    }

    /** « Répondre », ou « Modifier ma réponse ». */
    private function form(User $reader, OfferReview $review): TestResponse
    {
        return $this->api($reader, 'GET', "/forms/offer.review.reply?record={$review->booking_id}");
    }

    /** @return list<array<string, mixed>> */
    private function listed(?User $reader = null): array
    {
        return $this->api($reader, 'GET', '/lists/offer.reviews?'.http_build_query(['filter' => ['offer' => $this->offer->getKey()]]))->assertOk()->json('data.items');
    }

    public function test_everyone_reads_the_reply_below_the_review(): void
    {
        $review = $this->review();
        // L'avis seul, « Répondre » en bouton ; il ouvre le formulaire de la réponse par-dessus.
        $panel = $this->panel($this->host, $review, 'received')->assertOk()->json('data');
        $open = fn (array $action): array => ['label' => $action['label'], ...$action['form'], 'opens_in' => $action['opens_in']];
        $this->assertSame('voyageur', $panel['avatar']['name']);
        $this->assertSame([[], true, null], [$panel['fields'], $panel['submit']['hidden'], $panel['review']['reply']]);
        $this->assertSame(['label' => 'Répondre', 'form' => 'offer.review.reply', 'record' => (string) $review->booking_id, 'opens_in' => 'sheet'], $open($panel['review']['answer']));
        $this->assertNull($this->panel($this->guest, $review, 'given')->json('data.review.answer'));
        $form = $this->form($this->host, $review)->assertOk()->json('data');
        // À qui il répond, seul dans le titre.
        $this->assertSame(['voyageur', null, true, []], [$form['navigation_title'], $form['navigation_subtitle'] ?? null, $form['fit_content'], $form['after_submit'] ?? []]);
        $this->assertSame([['reply'], 'Votre réponse', "Publique : tout le monde la lira sous l'avis."], [array_column($form['fields'], 'name'), $form['fields'][0]['label'], $form['fields'][0]['help']]);
        $this->assertSame(['Publier la réponse', 'PUT', "/v1/bookings/{$review->booking_id}/review-reply", 'back'], [$form['submit']['label'], $form['submit']['method'], $form['submit']['endpoint'], $form['submit']['success']['action']]);

        $long = str_repeat('Les travaux sont finis. ', 20).'Merci.';
        $this->answer($review, $long)->assertNoContent();

        // Son nom, la date dessous comme celle d'un avis, le texte.
        $expected = ['title' => 'hote', 'date' => "à l'instant", 'text' => $long];
        $this->assertEquals($expected, $this->listed()[0]['reply']);
        $this->assertEquals($expected, Arr::except($this->api($this->guest, 'GET', '/lists/offer.member.advertiser_reviews?'.http_build_query(['filter' => ['member' => $this->host->getKey()]]))->json('data.items.0.reply'), 'action'));
        // Le client, dans le panneau de son avis : à lire, rien à remplir.
        $mine = $this->panel($this->guest, $review, 'given')->assertOk()->json('data');
        $this->assertEquals([$expected, []], [Arr::except($mine['review']['reply'], 'action'), $mine['fields']]);
        $this->guest->update(['locale' => 'en']);
        $this->assertSame(['hote', 'just now'], [($read = $this->listed($this->guest->fresh())[0]['reply'])['title'], $read['date']]);

        // L'annonceur la lit sous l'avis, un crayon à sa droite : il la retrouve dans le champ, et peut la supprimer.
        $panel = $this->panel($this->host, $review, 'received')->json('data.review');
        $this->assertSame([null, 'hote', $long], [$panel['answer'], $panel['reply']['title'], $panel['reply']['text']]);
        $this->assertSame(['label' => 'Modifier ma réponse', 'form' => 'offer.review.reply', 'record' => (string) $review->booking_id, 'opens_in' => 'sheet'], $open($panel['reply']['action']));
        $this->assertSame('pencil', $panel['reply']['action']['icon']['ios']);
        $form = $this->form($this->host, $review)->json('data');
        $this->assertStringContainsString($long, json_encode($form['fields'][0], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
        $this->assertSame(['Enregistrer', 'voyageur'], [$form['submit']['label'], $form['navigation_title']]);
        // « Supprimer », au centre, ouvre son formulaire, comme pour un avis (décision 2027-01-01-supprimer-avis-formulaire).
        $record = (string) $review->booking_id;
        $this->assertSame([['Supprimer', true, true, ['name' => 'offer.review.reply.delete', 'params' => ['record' => $record], 'opens_in' => 'sheet']]], array_map(fn (array $action): array => [$action['label'], $action['centered'], $action['destructive'], $action['form']], $form['after_submit']));
        $delete = fn (User $user): TestResponse => $this->api($user, 'GET', '/forms/offer.review.reply.delete?record='.$record);
        $form = $delete($this->host)->assertOk()->json('data');
        $this->assertSame(['Supprimer votre réponse', [], 'Supprimer', 'DELETE', "/v1/bookings/{$record}/review-reply", true], [$form['navigation_title'], $form['fields'], $form['submit']['label'], $form['submit']['method'], $form['submit']['endpoint'], $form['submit']['destructive']]);
        // Ni logement ni séjour : le panneau dessous les montre.
        $this->assertSame([null, null], [$form['navigation_subtitle'] ?? null, $form['subtitle'] ?? null]);
        $this->assertStringContainsString('Vous pourrez en publier une autre.', $form['description']);
        $delete($this->guest)->assertNotFound();
        $this->api($this->host, 'DELETE', "/bookings/{$record}/review-reply")->assertNoContent();
        $delete($this->host)->assertNotFound();
    }

    public function test_only_the_advertiser_replies_and_only_once_the_review_is_public(): void
    {
        $hidden = $this->review(5);
        $this->answer($hidden)->assertNotFound();
        $this->form($this->host, $hidden)->assertNotFound();
        // Les deux donnés : public, donc ouvert à la réponse.
        GuestReview::query()->create(['booking_id' => $hidden->booking_id, 'user_id' => $this->host->getKey(), 'rating' => 4, 'comment' => 'Bien.']);
        $this->answer($hidden)->assertNoContent();

        $review = $this->review();
        $this->answer($review, by: $this->guest)->assertNotFound();
        $this->form($this->guest, $review)->assertNotFound();
        $this->answer($review, by: User::factory()->create())->assertNotFound();
        $this->api($this->guest, 'DELETE', "/bookings/{$hidden->booking_id}/review-reply")->assertNotFound();
        $this->api(null, 'PUT', "/bookings/{$review->booking_id}/review-reply", ['reply' => 'x'])->assertUnauthorized();
        $this->answer($review, '')->assertUnprocessable();
        $this->answer($review, '   ')->assertUnprocessable();
        $this->answer($review, str_repeat('a', 501))->assertUnprocessable();
        $this->assertSame(1, OfferReviewReply::query()->count());
        // L'annonce archivée n'y change rien.
        $this->offer->forceFill(['status' => 'archived'])->save();
        $this->answer($review)->assertNoContent();
    }

    public function test_the_guest_gets_a_single_mail(): void
    {
        $review = $this->review();
        $this->answer($review)->assertNoContent();
        $this->answer($review, 'Une autre phrase.')->assertNoContent();
        $this->api($this->host, 'DELETE', "/bookings/{$review->booking_id}/review-reply")->assertNoContent();
        $this->assertArrayNotHasKey('reply', $this->listed()[0]);
        $this->assertNull(OfferReviewReply::query()->withTrashed()->sole()->comment);
        $this->answer($review, 'De retour.')->assertNoContent();
        $this->assertSame('De retour.', $this->listed()[0]['reply']['text']);

        Notification::assertSentToTimes($this->guest, ReviewReplied::class, 1);
        Notification::assertSentTo($this->guest, ReviewReplied::class, function (ReviewReplied $sent, array $channels): bool {
            app()->setLocale('fr');
            $mail = $sent->toMail($this->guest);
            $this->assertSame(['hote a répondu à votre avis sur « Studio »', 'Voir la réservation'], [$mail->subject, $mail->actionText]);

            return $channels === ['mail'];
        });
    }

    public function test_a_blocked_suspended_or_deleted_guest_is_not_told(): void
    {
        $block = MemberBlock::query()->create(['blocker_id' => $this->guest->getKey(), 'blocked_id' => $this->host->getKey()]);
        $this->answer($this->review())->assertNoContent();
        $block->delete();

        $suspended = User::factory()->create(['suspended_at' => now()]);
        $this->answer($this->review(21, $suspended))->assertNoContent();
        $deleted = User::factory()->create();
        $review = $this->review(22, $deleted);
        $deleted->delete();
        $this->answer($review)->assertNoContent();

        Notification::assertNothingSent();
    }

    public function test_the_reply_follows_its_review_and_changes_no_rating_nor_order(): void
    {
        $first = $this->review(30);
        $this->travel(1)->minutes();
        $this->review(25, User::factory()->create());
        $state = fn (): array => [array_column($this->listed(), 'id'), $this->offer->fresh()->reviews_avg_rating, $this->offer->fresh()->reviews_count];
        $before = $state();
        $this->travel(1)->minutes();
        $this->answer($first)->assertNoContent();
        $this->assertSame($before, $state());

        $moderation = app(ReviewModerationService::class);
        $moderation->remove($first->fresh(), MemberReportReasonEnum::OTHER, null, null);
        $this->assertStringNotContainsString('Les travaux', json_encode($this->listed(), JSON_THROW_ON_ERROR));
        $this->answer($first, 'Encore.')->assertNotFound();
        $moderation->restore(OfferReview::query()->withRemoved()->find($first->getKey()), null);
        $this->assertSame('Les travaux sont finis.', collect($this->listed())->firstWhere('id', (string) $first->getKey())['reply']['text']);

        $first->fresh()->delete();
        $this->assertSame(0, OfferReviewReply::query()->withTrashed()->count());
    }

    public function test_the_team_removes_the_reply_alone_then_puts_it_back(): void
    {
        $review = $this->review();
        $this->answer($review)->assertNoContent();
        $note = GuestReview::query()->create(['booking_id' => $review->booking_id, 'user_id' => $this->host->getKey(), 'rating' => 1, 'comment' => 'Mal.']);
        $admin = User::factory()->create();
        $moderation = app(ReviewModerationService::class);
        $moderation->remove($note, MemberReportReasonEnum::BEHAVIOR, null, $admin);
        $moderation->remove($review->reply, MemberReportReasonEnum::INAPPROPRIATE, 'Le numéro du client.', $admin);
        $moderation->remove($review->fresh()->givenReply, MemberReportReasonEnum::INAPPROPRIATE, null, $admin);

        // L'avis reste, sa réponse non ; l'annonceur l'apprend dans un fil à elle, à côté de celui de son avis.
        $this->assertSame(['Bruyant.', false], [$this->listed()[0]['quote'], isset($this->listed()[0]['reply'])]);
        $this->assertSame([MemberMeasure::REVIEW_REMOVED, MemberMeasure::REPLY_REMOVED], MemberMeasure::query()->orderBy('id')->pluck('kind')->all());
        $measure = MemberMeasure::query()->where('kind', MemberMeasure::REPLY_REMOVED)->sole();
        $this->assertSame('Réponse retirée · '.MemberReportReasonEnum::INAPPROPRIATE->label('fr'), $this->inFrench(fn (): string => $measure->pageTitle()));
        $this->assertTrue($measure->acceptsMessages(MemberMeasure::TOPIC));
        $text = (string) $measure->conversationFor()->messages()->sole()->body;
        $this->assertStringStartsWith("Votre réponse à l'avis sur « Studio » a été retirée", $text);
        $this->assertStringContainsString('Le numéro du client.', $text);
        Notification::assertSentToTimes($this->host, MemberNotice::class, 2);

        // Ni modifiée, ni remplacée, ni supprimée.
        $this->answer($review, 'Autre.')->assertForbidden();
        $this->api($this->host, 'DELETE', "/bookings/{$review->booking_id}/review-reply")->assertForbidden();
        $panel = $this->panel($this->host, $review, 'received')->json('data');
        $this->assertSame([null, ['title' => 'hote', 'text' => "Retirée par l'équipe Stay"]], [$panel['review']['answer'], $panel['review']['reply']]);
        $this->form($this->host, $review)->assertForbidden();
        $this->assertNull($this->panel($this->guest, $review, 'given')->json('data.review.reply'));

        $moderation->restore($review->fresh()->givenReply, $admin);
        $this->assertSame('Les travaux sont finis.', $this->listed()[0]['reply']['text']);
        $this->assertNotNull($measure->fresh()->ended_at);
        $this->assertNull(MemberMeasure::query()->where('kind', MemberMeasure::REVIEW_REMOVED)->sole()->ended_at);
        $this->answer($review, 'Corrigée.')->assertNoContent();
    }

    public function test_a_review_hidden_again_hides_its_reply_and_holds_the_mail(): void
    {
        $review = $this->review();
        $this->answer($review)->assertNoContent();
        $sent = new ReviewReplied($review->reply);
        $this->assertTrue($sent->shouldSend($this->guest, 'mail'));

        // Le délai allongé : l'avis seul n'est plus public.
        Setting::current()->update(['review_edit_days' => 30]);
        $this->assertSame([], $this->listed());
        $this->assertNull($this->panel($this->guest, $review, 'given')->json('data.review.reply'));
        $this->assertFalse($sent->shouldSend($this->guest, 'mail'));
        Setting::current()->update(['review_edit_days' => 14]);
        $this->assertTrue($sent->shouldSend($this->guest, 'mail'));

        app(ReviewModerationService::class)->remove($review->fresh(), MemberReportReasonEnum::OTHER, null, null);
        $this->assertFalse($sent->shouldSend($this->guest, 'mail'));
    }

    public function test_the_list_reads_all_replies_at_once(): void
    {
        $count = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->listed();
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };
        $this->answer($this->review(20))->assertNoContent();
        $one = $count();
        foreach ([21, 22, 23] as $days) {
            $this->answer($this->review($days, User::factory()->create()))->assertNoContent();
        }
        $this->assertSame($one, $count());
    }

    private function inFrench(callable $read): string
    {
        app()->setLocale('fr');

        return $read();
    }
}
