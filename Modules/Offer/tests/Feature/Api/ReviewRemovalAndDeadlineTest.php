<?php

namespace Modules\Offer\Tests\Feature\Api;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
use Modules\Offer\Notifications\BookingReviewInvitation;
use Modules\Offer\Notifications\GuestReviewInvitation;
use Modules\Offer\Notifications\ReviewReceived;
use Modules\Offer\Services\ReviewModerationService;
use Modules\Offer\Support\BookingSpaceMenu;
use Tests\TestCase;

/**
 * Une seule date limite pour les deux avis d'un séjour, son rappel, et le retrait d'un avis par l'équipe (contrat
 * 2026-12-25-moderation-et-delai-des-avis).
 */
class ReviewRemovalAndDeadlineTest extends TestCase
{
    use RefreshDatabase;

    private User $host;

    private User $guest;

    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
        Country::factory()->create(['code' => 'CM', 'currency' => 'XAF', 'name' => ['fr' => 'Cameroun', 'en' => 'Cameroon']]);
        $this->seed(OfferDatabaseSeeder::class);
        Setting::current()->update(['partner_notify_user_id' => User::factory()->create(['locale' => 'fr'])->getKey()]);
        $this->host = User::factory()->create(['locale' => 'fr', 'name' => 'hote', 'email_verified_at' => now()]);
        $this->guest = User::factory()->create(['locale' => 'fr', 'name' => 'voyageur', 'email_verified_at' => now()]);
        Notification::fake();
    }

    private function api(User $user, string $method, string $uri, array $data = []): TestResponse
    {
        $this->app['auth']->forgetGuards();
        MemberBlock::forget();

        return $this->withToken($user->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])->json($method, '/api/v1'.$uri, $data);
    }

    /** Un séjour fini il y a `$days` jours. */
    private function stay(int $days = 2): Booking
    {
        return Booking::factory()->for($this->guest)->for(Offer::factory()->for($this->host, 'user')->create(['status' => 'published', 'title' => ['fr' => 'Studio']]))
            ->status(BookingStatusEnum::COMPLETED)->create(['check_in' => today()->subDays($days + 3), 'check_out' => today()->subDays($days)]);
    }

    private function review(Booking $stay, float $rating = 4): TestResponse
    {
        return $this->api($this->guest, 'PUT', "/bookings/{$stay->getKey()}/review", ['rating' => $rating, 'comment' => 'Avis du client.']);
    }

    private function rate(Booking $stay, float $rating = 3): TestResponse
    {
        return $this->api($this->host, 'PUT', "/bookings/{$stay->getKey()}/guest-review", ['rating' => $rating, 'comment' => 'Avis de l\'hôte.']);
    }

    /** @return array<string, mixed>|null */
    private function block(User $reader, Booking $stay, string $key): ?array
    {
        return collect($this->api($reader, 'GET', '/auth/me/menu/booking.'.$stay->getKey())->assertOk()->json('data'))->firstWhere('key', $key);
    }

    /** @return list<string> */
    private function mine(User $reader, string $view): array
    {
        $role = $reader->is($this->host) ? 'advertiser' : 'member';

        return array_column($this->api($reader, 'GET', '/lists/offer.my_reviews?'.http_build_query(['filter' => ['role' => $role, 'view' => $view]]))->assertOk()->json('data.items'), 'id');
    }

    public function test_the_same_day_ends_both_reviews(): void
    {
        $last = $this->stay(14);
        $this->review($last)->assertNoContent();
        $this->review($last, 5)->assertNoContent();
        $this->rate($last)->assertNoContent();

        $over = $this->stay(15);
        $this->review($over)->assertForbidden()->assertJsonPath('message', 'Le délai pour donner votre avis est passé.');
        $this->rate($over)->assertForbidden()->assertJsonPath('message', 'Le délai pour donner votre avis est passé.');
        $this->api($this->guest, 'GET', '/forms/offer.review?record='.$over->getKey())->assertForbidden();
        $this->api($this->host, 'POST', "/bookings/{$over->getKey()}/invite-review")->assertForbidden();
        // Ni bloc, ni bouton, ni « Avis à donner ».
        $this->assertNull($this->block($this->guest, $over, 'review'));
        $this->assertNull($this->block($this->host, $over, 'other_review'));
        $this->assertSame([[], []], [$this->mine($this->guest, 'pending'), $this->mine($this->host, 'pending')]);
    }

    public function test_a_single_review_is_read_by_nobody_while_the_other_can_still_answer(): void
    {
        $stay = $this->stay(10);
        $this->rate($stay, 1)->assertNoContent();
        $guestRating = fn (): int => GuestReview::query()->revealed()->count();
        $this->assertSame([0, false], [$guestRating(), GuestReview::query()->sole()->isRevealed()]);
        $this->assertSame([], $this->mine($this->guest, 'received'));
        $this->assertSame("Vous avez jusqu'au ".today()->addDays(4)->locale('fr')->isoFormat('ll').' pour donner votre avis. Une fois envoyé, il ne se modifie plus : les deux avis sont figés.', $this->api($this->guest, 'GET', '/forms/offer.review?record='.$stay->getKey())->json('data.description'));
        $hidden = 'Déjà donné : il s\'affichera quand vous aurez donné le vôtre';
        $this->assertStringStartsWith(mb_substr($hidden, 0, 10), $this->block($this->guest, $stay, 'other_review')['description']);

        // Bloquer l'autre lui ôte le droit de noter, sans rien lui montrer : débloqué, il noterait en l'ayant lu.
        $block = MemberBlock::query()->create(['blocker_id' => $this->guest->getKey(), 'blocked_id' => $this->host->getKey()]);
        $this->assertSame("Déjà donné : il s'affichera après le ".today()->addDays(4)->locale('fr')->isoFormat('ll').'.', $this->block($this->guest, $stay, 'other_review')['description']);
        $this->assertStringNotContainsString('hôte', json_encode($this->block($this->guest, $stay, 'other_review'), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
        $this->api($this->guest, 'GET', '/forms/offer.review.show?record='.$stay->getKey().'.received')->assertNotFound();
        $this->assertSame([], $this->mine($this->guest, 'received'));
        $block->delete();
        MemberBlock::forget();

        // Le dernier jour, toujours caché ; le lendemain, public, et le client ne peut plus répondre.
        $this->travelTo(today()->addDays(4)->endOfDay());
        $this->assertSame(0, $guestRating());
        $this->travelTo(today()->addDay());
        $this->assertSame(1, $guestRating());
        $this->assertSame([(string) $stay->getKey()], $this->mine($this->guest, 'received'));
        $this->review($stay)->assertForbidden();
    }

    public function test_the_first_review_of_a_guest_tells_the_host(): void
    {
        app()->setLocale('fr');
        $stay = $this->stay();
        $this->review($stay)->assertNoContent();
        // Selon ses canaux, rien dans l'app ; une seule fois, même s'il change son avis.
        Notification::assertSentTo($this->host, ReviewReceived::class, fn (ReviewReceived $sent, array $channels): bool => $channels === ['mail']);
        $this->review($stay, 5)->assertNoContent();
        Notification::assertSentToTimes($this->host, ReviewReceived::class, 1);

        // À l'aveugle : sans la note, avec le bouton pour donner le sien.
        $sent = fn (Booking $of): ReviewReceived => new ReviewReceived(OfferReview::query()->where('booking_id', $of->getKey())->sole());
        $mail = $sent($stay)->toMail($this->host);
        $this->assertSame(['Nouvel avis sur « Studio »', 'Laisser votre avis'], [$mail->subject, $mail->actionText]);
        $this->assertStringStartsWith($this->guest->display_name.' a donné son avis après son séjour à « Studio » (', $mail->introLines[0]);
        $this->assertStringEndsWith('Donnez le vôtre pour le lire.', $mail->introLines[0]);
        $this->assertStringNotContainsString('5,0', $mail->introLines[0].$sent($stay)->toSms($this->host));

        // Il a noté le premier : la note.
        $stay = $this->stay();
        $this->rate($stay)->assertNoContent();
        $this->review($stay)->assertNoContent();
        $this->assertStringContainsString(' a donné la note de 4,0/5 après son séjour', $sent($stay)->toMail($this->host)->introLines[0]);
        $this->assertSame('Voir la réservation', $sent($stay)->toMail($this->host)->actionText);
        $this->assertStringContainsString('4,0/5', $sent($stay)->toSms($this->host));
    }

    public function test_a_sent_review_is_only_called_public_when_it_is(): void
    {
        $saved = fn (User $user, string $form, Booking $stay): ?string => $this->api($user, 'GET', "/forms/{$form}?record=".$stay->getKey())->assertOk()->json('data.submit.success.message');
        $pending = "Avis enregistré. Il sera public après celui de l'autre, ou après le ".today()->addDays(12)->locale('fr')->isoFormat('ll').'.';
        $stay = $this->stay();
        $this->assertSame([$pending, $pending], [$saved($this->guest, 'offer.review', $stay), $saved($this->host, 'offer.booking.review-guest', $stay)]);
        // Le sien donné, il peut encore le modifier : toujours pas public ; pour l'autre, l'envoi rend les deux publics.
        $this->review($stay)->assertNoContent();
        $this->assertSame([$pending, 'Merci, votre avis est publié.'], [$saved($this->guest, 'offer.review', $stay), $saved($this->host, 'offer.booking.review-guest', $stay)]);
    }

    public function test_a_guest_who_cannot_answer_is_told_the_date_instead(): void
    {
        app()->setLocale('fr');
        $stay = $this->stay(10);
        MemberBlock::query()->create(['blocker_id' => $this->guest->getKey(), 'blocked_id' => $this->host->getKey()]);
        $this->rate($stay)->assertNoContent();
        MemberBlock::forget();
        $mail = (new ReviewReceived($stay->guestReview()->sole()))->toMail($this->guest);
        $this->assertStringEndsWith("Il s'affichera après le ".today()->addDays(4)->locale('fr')->isoFormat('ll').'.', $mail->introLines[0]);
        $this->assertSame('Voir la réservation', $mail->actionText);
    }

    public function test_the_nightly_summary_follows_the_deadline(): void
    {
        $stay = $this->stay(10);
        $this->review($stay)->assertNoContent();
        $offer = $stay->offer;
        $this->travelTo(today()->addDays(4)->addMinutes(15));
        $this->artisan('review:refresh-summaries')->assertSuccessful();
        $this->assertSame(0, $offer->fresh()->reviews_count);
        $this->travelTo(today()->addDay()->addMinutes(15));
        $this->artisan('review:refresh-summaries')->assertSuccessful();
        $this->assertSame(['4.00', 1], [$offer->fresh()->reviews_avg_rating, $offer->fresh()->reviews_count]);
    }

    public function test_changing_the_period_updates_the_ratings(): void
    {
        $stay = $this->stay(10);
        $this->review($stay)->assertNoContent();
        $this->assertSame(0, $stay->offer->fresh()->reviews_count);
        Setting::current()->update(['review_edit_days' => 7]);
        $this->assertSame(1, $stay->offer->fresh()->reviews_count);
        Setting::current()->update(['review_edit_days' => 20]);
        $this->assertSame(0, $stay->offer->fresh()->reviews_count);
    }

    public function test_the_reminder_leaves_once_three_days_before_to_who_has_not_answered(): void
    {
        $early = $this->stay(10);
        $due = $this->stay(11);
        $given = $this->stay(12);
        $this->review($given)->assertNoContent();
        $over = $this->stay(15);

        $this->artisan('booking:remind-reviews')->assertSuccessful();
        $this->artisan('booking:remind-reviews')->assertSuccessful();

        $sent = fn (string $class, User $to): array => Notification::sent($to, $class, fn ($notification): bool => $notification->reminder)->map(fn ($notification): int => (int) $notification->booking->getKey())->all();
        $this->assertSame([(int) $due->getKey()], $sent(BookingReviewInvitation::class, $this->guest));
        $this->assertSame([(int) $due->getKey(), (int) $given->getKey()], $sent(GuestReviewInvitation::class, $this->host));
        $this->assertNull($early->fresh()->review_reminded_at);
        $this->assertNull($over->fresh()->review_reminded_at);

        app()->setLocale('fr');
        $mail = (new BookingReviewInvitation($due, reminder: true))->toMail($this->guest);
        $this->assertSame('Derniers jours pour donner votre avis sur « Studio »', $mail->subject);
        $this->assertStringContainsString(today()->addDays(3)->locale('fr')->isoFormat('ll'), $mail->introLines[0]);
        $this->assertStringContainsString('voyageur', (new GuestReviewInvitation($due, reminder: true))->toSms($this->host));
    }

    public function test_no_reminder_with_a_very_short_period_nor_when_the_review_would_be_refused(): void
    {
        $this->stay(12);
        $this->host->forceFill(['suspended_at' => now()])->save();
        $this->artisan('booking:remind-reviews')->assertSuccessful();
        $this->host->forceFill(['suspended_at' => null])->save();
        Setting::current()->update(['review_edit_days' => 4]);
        $this->stay(2);
        $this->artisan('booking:remind-reviews')->assertSuccessful();
        Notification::assertNothingSent();
    }

    public function test_a_removed_review_disappears_is_told_to_its_author_and_cannot_be_given_again(): void
    {
        $stay = $this->stay();
        $this->review($stay, 1)->assertNoContent();
        $this->rate($stay)->assertNoContent();
        $offer = $stay->offer;
        $this->assertSame(1, $offer->fresh()->reviews_count);
        $review = OfferReview::query()->sole();
        $dates = [$review->created_at->toIso8601String(), $review->updated_at->toIso8601String()];
        $this->travel(5)->minutes();

        $service = app(ReviewModerationService::class);
        $service->remove($review, MemberReportReasonEnum::BEHAVIOR, 'Merci de rester courtois.', null);
        $service->remove($review, MemberReportReasonEnum::BEHAVIOR, null, null);

        // Plus rien de lui dans l'app ; l'autre garde le sien, public et figé.
        $this->assertSame([0, null, 0], [$offer->fresh()->reviews_count, $offer->fresh()->reviews_avg_rating, OfferReview::query()->count()]);
        $this->assertSame([[], []], [$this->mine($this->host, 'received'), $this->mine($this->guest, 'given')]);
        $this->assertNull($this->block($this->host, $stay, 'other_review'));
        $this->assertSame(1, GuestReview::query()->revealed()->count());
        $this->rate($stay, 5)->assertForbidden();
        $this->api($this->host, 'POST', "/bookings/{$stay->getKey()}/invite-review")->assertForbidden();

        // Lui : le dit, et ne le redonne pas.
        $this->assertSame("Retiré par l'équipe Stay", $this->block($this->guest, $stay, 'review')['description']);
        $this->assertSame([(string) $stay->getKey()], $this->mine($this->guest, 'received'));
        $this->assertSame([], $this->mine($this->guest, 'pending'));
        $this->review($stay, 1)->assertForbidden()->assertJsonPath('message', "Votre avis a été retiré par l'équipe : vous ne pouvez pas en donner un autre pour ce séjour.");
        $this->api($this->guest, 'PUT', "/offers/{$offer->getKey()}/review", ['rating' => 1, 'comment' => 'Encore.'])->assertForbidden();
        $this->api($this->guest, 'DELETE', "/offers/{$offer->getKey()}/review")->assertNotFound();

        // Prévenu une fois, par e-mail ; l'autre, non.
        Notification::assertSentToTimes($this->guest, MemberNotice::class, 1);
        Notification::assertNotSentTo($this->host, MemberNotice::class);
        app()->setLocale('fr');
        $mail = Notification::sent($this->guest, MemberNotice::class)->first()->toMail($this->guest);
        $this->assertSame(['Votre avis sur « Studio » a été retiré', 'Motif : Comportement inapproprié.', "Un avis reste respectueux : pas d'insultes, de menaces ni de discrimination."], [$mail->subject, ...array_slice($mail->introLines, 0, 2)]);
        $this->assertSame("Si vous pensez qu'il s'agit d'une erreur, répondez-nous dans l'app, onglet Messages.", end($mail->introLines));
        // Les autres mesures : l'invitation à ouvrir l'app, une seule fois.
        $this->assertCount(1, (new MemberNotice('Sujet', (string) __('auth::measure.notify.see_messages')))->toMail($this->guest)->introLines);
        $measure = MemberMeasure::query()->sole();
        // Le bloc « Votre avis » ouvre ce fil ; l'autre membre n'a aucun lien vers lui.
        $this->assertSame($measure->conversationFor()->appLink(), $this->block($this->guest, $stay, 'review')['link']);
        $this->assertStringNotContainsString($measure->conversationFor()->uuid, $this->api($this->host, 'GET', '/auth/me/menu/booking.'.$stay->getKey())->getContent());
        $thread = fn (): array => $this->api($this->guest, 'GET', '/conversations/'.$measure->conversationFor()->uuid)->assertOk()->json('data');
        $page = $thread();
        $this->assertSame(['Avis retiré · Comportement inapproprié', 'Retiré', 'Écrire'], [$page['title'], $page['tag']['label'], $page['link_label']]);
        $this->assertStringStartsWith('Studio · Séjour ', $page['type_label']);
        $this->assertStringContainsString('votre avis sur « Studio »', $page['history'][0]['message']);
        $this->assertStringContainsString('Merci de rester courtois.', $page['history'][0]['message']);
        $this->assertSame([['Voir la réservation', BookingSpaceMenu::link($stay)]], array_map(fn (array $entry): array => [$entry['label'], $entry['link']], $page['menu']));
        $this->api($this->host, 'GET', '/conversations/'.$measure->conversationFor()->uuid)->assertNotFound();
        $filtered = $this->api($this->guest, 'GET', '/lists/conversations?'.http_build_query(['filter' => ['about' => 'team', 'topic' => ['measure_review_removed']]]))->json('data.items');
        $this->assertCount(1, $filtered);
        // Le pays du séjour décide de l'équipe qui le lit.
        $this->assertSame((int) $stay->country_id, $measure->countryId());

        // Remis : tel qu'il était, ses dates comprises, et le même fil le dit.
        $service->restore($review, null);
        $service->restore($review, null);
        $restored = OfferReview::query()->sole();
        $this->assertSame([1.0, 'Avis du client.', ...$dates], [$restored->rating, $restored->comment, $restored->created_at->toIso8601String(), $restored->updated_at->toIso8601String()]);
        $this->assertSame([1, '1.00'], [$offer->fresh()->reviews_count, $offer->fresh()->reviews_avg_rating]);
        $page = $thread();
        $this->assertSame(['Remis', 2], [$page['tag']['label'], count($page['history'])]);
        $this->assertStringContainsString('de nouveau pris en compte', $page['history'][1]['message']);
        // Retiré encore : le même fil reprend.
        $service->remove($restored, MemberReportReasonEnum::FALSE_INFO, null, null);
        $page = $thread();
        $this->assertSame(['Avis retiré · Informations fausses', 'Retiré', 3], [$page['title'], $page['tag']['label'], count($page['history'])]);
        $this->assertSame(1, MemberMeasure::query()->count());
    }

    public function test_the_review_of_an_advertiser_is_removed_the_same_way(): void
    {
        $stay = $this->stay();
        $this->rate($stay, 1)->assertNoContent();
        app(ReviewModerationService::class)->remove(GuestReview::query()->sole(), MemberReportReasonEnum::INAPPROPRIATE, null, null);

        $this->rate($stay, 1)->assertForbidden();
        $this->assertSame(MemberMeasure::query()->sole()->conversationFor()->appLink(), $this->block($this->host, $stay, 'review')['link']);
        $this->assertSame([], $this->mine($this->host, 'pending'));
        // Son formulaire n'annonce plus un avis qu'il ne lira pas.
        $this->assertStringNotContainsString((string) __('offer::review.other_given', [], 'fr'), (string) json_encode($this->api($this->guest, 'GET', '/forms/offer.review?record='.$stay->getKey())->assertOk()->json('data'), JSON_UNESCAPED_UNICODE));
        // Le client peut encore donner le sien ; donné, les deux l'ont été : figé et public.
        $this->review($stay)->assertNoContent();
        $this->review($stay, 5)->assertForbidden();
        $this->assertSame(1, $stay->offer->fresh()->reviews_count);
        $this->assertStringContainsString('votre avis sur voyageur', MemberMeasure::query()->sole()->conversationFor()->messages()->first()->body);
        Notification::assertSentTo($this->host, MemberNotice::class, fn (MemberNotice $notice): bool => $notice->subject === 'Votre avis sur voyageur a été retiré');
    }

    public function test_the_mail_leaves_whatever_the_preferences_and_nothing_to_a_deleted_or_suspended_author(): void
    {
        $notice = new MemberNotice('Sujet', 'Texte', alwaysMail: true);
        $this->guest->forceFill(['notification_settings' => ['account_activity' => ['email' => false, 'sms' => false]]])->save();
        $this->assertContains('mail', $notice->via($this->guest->fresh()));

        $suspended = $this->stay();
        $this->review($suspended)->assertNoContent();
        $this->guest->forceFill(['suspended_at' => now()])->save();
        app(ReviewModerationService::class)->remove(OfferReview::query()->sole(), MemberReportReasonEnum::OTHER, null, null);
        Notification::assertNotSentTo($this->guest, MemberNotice::class);
        $this->assertSame(1, MemberMeasure::query()->count());

        $this->rate($suspended)->assertNoContent();
        $this->host->delete();
        app(ReviewModerationService::class)->remove(GuestReview::query()->sole(), MemberReportReasonEnum::OTHER, null, null);
        Notification::assertNotSentTo($this->host, MemberNotice::class);
        $this->assertSame([1, 0], [MemberMeasure::query()->count(), GuestReview::query()->count()]);
    }
}
