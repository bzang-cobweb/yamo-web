<?php

namespace Modules\Offer\Tests\Feature\Filament;

use App\Models\Setting;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Modules\Auth\Contracts\MemberModeration;
use Modules\Auth\Enums\MemberReportActionEnum;
use Modules\Auth\Enums\MemberReportReasonEnum;
use Modules\Auth\Enums\PermissionEnum;
use Modules\Auth\Filament\Resources\MemberReportResource;
use Modules\Auth\Filament\Resources\MemberReportResource\Pages\ListMemberReports;
use Modules\Auth\Filament\Resources\MemberReportResource\Pages\ViewMemberReport;
use Modules\Auth\Models\MemberMeasure;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;
use Modules\Auth\Notifications\MemberNotice;
use Modules\Auth\Tests\Feature\Filament\AuthFilamentTestCase;
use Modules\Conversation\Models\ConversationMessage;
use Modules\Location\Models\Country;
use Modules\Offer\Filament\Resources\OfferReviewResource;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\OfferReview;
use Modules\Offer\Models\OfferReviewReply;
use Modules\Offer\Services\ReviewModerationService;
use Modules\Offer\Services\ReviewReplyService;

/** Un avis signalé au back-office (contrat 2027-01-01-signaler-un-avis) : son détail, le filtre, « Avis retiré ». */
class ReviewReportTest extends AuthFilamentTestCase
{
    private OfferReview $review;

    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
        Country::factory()->create(['code' => 'CH', 'currency' => 'CHF']);
        app()->setLocale('fr');
        Notification::fake();
        Setting::current()->update(['partner_notify_user_id' => User::factory()->create(['locale' => 'fr'])->getKey()]);
        $this->review = OfferReview::factory()->create(['rating' => 2, 'comment' => 'Texte signalé.']);
    }

    private function report(OfferReview|OfferReviewReply|null $about, array $more = []): MemberReport
    {
        return MemberReport::query()->create([
            'reporter_id' => User::factory()->create(['locale' => 'fr', 'name' => 'plaignant'.random_int(1, 99999)])->getKey(),
            'reported_id' => $about?->user_id ?? User::factory()->create()->getKey(),
            'review_type' => $about === null ? null : $about::reportType(),
            'review_id' => $about?->getKey(),
            'booking_id' => $about === null ? null : $this->review->booking_id,
            'review_rating' => $about instanceof OfferReview ? $about->rating : null,
            'review_text' => $about?->comment,
            'reason' => MemberReportReasonEnum::FALSE_INFO,
            'message' => 'Rien de vrai.',
            ...$more,
        ]);
    }

    private function reply(): OfferReviewReply
    {
        return OfferReviewReply::query()->create(['offer_review_id' => $this->review->getKey(), 'user_id' => $this->review->booking->host_id, 'comment' => 'Réponse signalée.']);
    }

    public function test_the_report_shows_the_text_as_reported_and_opens_the_review(): void
    {
        $this->actingAsSuperAdmin();
        $report = $this->report($this->review);
        $this->review->update(['comment' => 'Autre texte.']);

        $this->get(MemberReportResource::getUrl('view', ['record' => $report]))->assertOk()
            ->assertSee('Texte signalé.')->assertSee('Texte actuel')->assertSee('Autre texte.')->assertSee($this->review->booking->reference)
            ->assertSee(OfferReviewResource::getUrl('view', ['record' => $this->review]), false);
        // La page de l'avis : à traiter, avec son lien ; traité, plus rien.
        $page = OfferReviewResource::getUrl('view', ['record' => $this->review]);
        $this->get($page)->assertOk()->assertSee('1 signalement')->assertSee(MemberReportResource::getUrl('view', ['record' => $report]), false);
        $this->report($this->review);
        $this->get($page)->assertOk()->assertSee('2 signalements');
        MemberReport::query()->update(['handled_at' => now()]);
        $this->get($page)->assertOk()->assertDontSee('Signalements à traiter');
    }

    public function test_the_list_filters_members_offers_reviews_and_replies(): void
    {
        $this->actingAsSuperAdmin();
        $member = $this->report(null);
        $offer = $this->report(null, ['offer_id' => $this->review->booking->offer_id]);
        $review = $this->report($this->review);
        $reply = $this->report($this->reply());

        $page = Livewire::test(ListMemberReports::class)->assertCanSeeTableRecords([$member, $offer, $review, $reply]);
        foreach (['member' => $member, 'offer' => $offer, 'review' => $review, 'reply' => $reply] as $kind => $report) {
            $page->filterTable('kind', $kind)->assertCanSeeTableRecords([$report])->assertCountTableRecords(1)->removeTableFilters();
        }
    }

    public function test_handling_removes_the_review_and_tells_its_author_why_without_the_report(): void
    {
        $this->actingAsSuperAdmin();
        $report = $this->report($this->review);
        $author = $this->review->user;

        Livewire::test(ViewMemberReport::class, ['record' => $report->getKey()])
            ->mountAction('handle')
            ->assertSchemaStateSet(['removal_reason' => 'false_info'])
            ->setActionData(['action' => 'review_removed', 'removal_reason' => 'inappropriate', 'removal_note' => 'Restez courtois.'])
            ->callMountedAction()->assertHasNoActionErrors();

        $removed = OfferReview::query()->withRemoved()->sole();
        $this->assertSame([true, 'inappropriate', 'Restez courtois.', MemberReportActionEnum::REVIEW_REMOVED], [$removed->isRemoved(), $removed->removal_reason->value, $removed->removal_note, $report->fresh()->action]);
        $measure = MemberMeasure::query()->sole();
        $this->assertSame([MemberMeasure::REVIEW_REMOVED, (int) $author->getKey(), (int) $report->getKey()], [$measure->kind, (int) $measure->user_id, (int) $measure->report_id]);
        Notification::assertSentToTimes($author, MemberNotice::class, 1);
        Notification::assertSentTo($author, MemberNotice::class, fn (MemberNotice $mail): bool => ! str_contains(mb_strtolower($mail->text), 'signal'));
        $thread = (string) ConversationMessage::query()->whereIn('conversation_id', $measure->conversations()->select('conversations.id'))->value('body');
        $this->assertSame([true, false], [str_contains($thread, 'Restez courtois.'), str_contains(mb_strtolower($thread), 'signal')]);

        // Déjà retiré : plus proposé à l'autre signalement.
        $other = $this->report($this->review);
        Livewire::test(ViewMemberReport::class, ['record' => $other->getKey()])->callAction('handle', ['action' => 'review_removed'])->assertHasActionErrors(['action']);
    }

    public function test_handling_removes_a_reply_and_leaves_the_review(): void
    {
        $this->actingAsSuperAdmin();
        $report = $this->report($this->reply());
        Livewire::test(ViewMemberReport::class, ['record' => $report->getKey()])
            ->callAction('handle', ['action' => 'review_removed'])->assertHasActionErrors(['action']);
        Livewire::test(ViewMemberReport::class, ['record' => $report->getKey()])
            ->callAction('handle', ['action' => 'reply_removed', 'removal_reason' => 'false_info'])->assertHasNoActionErrors();

        $this->assertSame([0, 1], [OfferReviewReply::query()->count(), OfferReview::query()->count()]);
    }

    public function test_a_warning_or_suspension_keeps_the_review_and_does_not_name_the_report(): void
    {
        $this->actingAsSuperAdmin();
        foreach (['warning', 'suspended'] as $action) {
            $review = OfferReview::factory()->create(['comment' => 'Encore.']);
            $report = $this->report($review);
            Livewire::test(ViewMemberReport::class, ['record' => $report->getKey()])->callAction('handle', ['action' => $action])->assertHasNoActionErrors();
            $this->assertFalse($review->fresh()->isRemoved());
            Notification::assertSentTo($review->user, MemberNotice::class, fn (MemberNotice $mail): bool => ! str_contains(mb_strtolower($mail->text), 'signal'));
        }
    }

    public function test_the_author_reads_the_rule_of_reviews_not_the_one_of_listings(): void
    {
        $this->actingAsSuperAdmin();
        foreach (['review' => $this->review, 'reply' => $this->reply()] as $kind => $about) {
            $about->user->update(['locale' => 'fr']);
            $report = $this->report($about);
            Livewire::test(ViewMemberReport::class, ['record' => $report->getKey()])->callAction('handle', ['action' => 'warning'])->assertHasNoActionErrors();
            $thread = (string) ConversationMessage::query()->whereIn('conversation_id', MemberMeasure::query()->latest('id')->firstOrFail()->conversations()->select('conversations.id'))->value('body');
            $this->assertStringContainsString((string) __('auth::measure.'.$kind.'.rules.false_info'), $thread);
            $this->assertStringNotContainsString((string) __('auth::measure.rules.false_info'), $thread);
        }
    }

    public function test_a_reply_deleted_by_its_author_says_so_and_published_again_shows_both_texts(): void
    {
        $this->actingAsSuperAdmin();
        $reply = $this->reply();
        $page = MemberReportResource::getUrl('view', ['record' => $this->report($reply)]);
        $this->get($page)->assertOk()->assertDontSee('Texte actuel')->assertDontSee('Réponse supprimée');

        app(ReviewReplyService::class)->delete($this->review->booking);
        $this->get($page)->assertOk()->assertSee('Réponse signalée.')->assertSee('Réponse supprimée')->assertDontSee('Texte actuel');
        app(ReviewReplyService::class)->publish($this->review->booking, 'Nouveau texte.');
        $this->get($page)->assertOk()->assertSee('Réponse signalée.')->assertSee('Nouveau texte.')->assertDontSee('Réponse supprimée');
    }

    public function test_removing_needs_the_right_on_reviews_and_a_review_still_there(): void
    {
        $report = $this->report($this->reply());
        $this->actingAsUserWith(PermissionEnum::VIEW_USERS, PermissionEnum::UPDATE_USERS);
        Livewire::test(ViewMemberReport::class, ['record' => $report->getKey()])
            ->callAction('handle', ['action' => 'reply_removed', 'removal_reason' => 'false_info'])->assertHasActionErrors(['action']);

        $this->actingAsSuperAdmin();
        $keys = fn (): bool => app(MemberModeration::class)->canRemoveReportedReview($report->fresh(), auth()->user());
        $this->assertTrue($keys());
        OfferReviewReply::query()->sole()->delete();
        $this->assertFalse($keys());
        $review = $this->report($this->review);
        app(ReviewModerationService::class)->remove($this->review, MemberReportReasonEnum::OTHER, null, null);
        $this->assertFalse(app(MemberModeration::class)->canRemoveReportedReview($review->fresh(), auth()->user()));
        $this->assertSame(1, Booking::query()->whereKey($this->review->booking_id)->count());
    }
}
