<?php

namespace Modules\Offer\Support;

use Bza\Form\Support\AppScreen;
use Bza\Form\Support\ListItem;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;
use Modules\Auth\Services\MemberReportService;
use Modules\Offer\Forms\ReviewReportForm;
use Modules\Offer\Models\GuestReview;
use Modules\Offer\Models\OfferReview;
use Modules\Offer\Models\OfferReviewReply;

/**
 * Signaler un avis ou la réponse d'un annonceur (contrat 2027-01-01-signaler-un-avis) : ce qui est signalé, et son drapeau, le même
 * partout, « Signaler » puis « Voir mon signalement ».
 */
final class ReviewReport
{
    /** @var array<string, class-string<OfferReview|GuestReview|OfferReviewReply>> */
    public const MODELS = [
        MemberReport::OFFER_REVIEW => OfferReview::class,
        MemberReport::GUEST_REVIEW => GuestReview::class,
        MemberReport::REVIEW_REPLY => OfferReviewReply::class,
    ];

    /** Pas encore signalé : un drapeau vide. */
    public const FLAG = ['ios' => 'flag', 'android' => 'flag'];

    /** Signalé par ce compte : un drapeau plein. */
    public const FLAG_FILLED = ['ios' => 'flag.fill', 'android' => 'flag_check'];

    /** L'avis ou la réponse `$id`, pas retiré ; sinon `null`. */
    public static function find(string $type, string $id): OfferReview|GuestReview|OfferReviewReply|null
    {
        $model = self::MODELS[$type] ?? null;

        return $model === null || ! ctype_digit($id) ? null : $model::query()->find((int) $id);
    }

    /** Le signalement de ce texte par ce compte, s'il l'a déjà signalé. */
    public static function of(User $reporter, OfferReview|GuestReview|OfferReviewReply $review): ?MemberReport
    {
        return app(MemberReportService::class)->find($reporter, MemberReport::targetOfReview($review::reportType(), (int) $review->getKey()));
    }

    /** Ce qui distingue un avis de sa réponse dans les textes (`offer::report.review`, `offer::report.reply`). */
    public static function texts(OfferReview|GuestReview|OfferReviewReply $review): string
    {
        return 'offer::report.'.($review instanceof OfferReviewReply ? 'reply' : 'review').'.';
    }

    /** Ce que porte le formulaire : `offer_review.12`. */
    public static function record(OfferReview|GuestReview|OfferReviewReply $review): string
    {
        return $review::reportType().'.'.$review->getKey();
    }

    /**
     * Le drapeau à droite de ce texte (décision 2027-01-01-drapeau-par-texte), en arguments d'une icône de `ListItem` : vide, le
     * signaler ; plein, « Voir mon signalement » (`$report`, celui de ce compte). Le même panneau par-dessus l'avis pour les deux
     * (décision 2027-01-01-mon-signalement-en-panneau).
     *
     * @return array<string, mixed>
     */
    public static function icon(OfferReview|GuestReview|OfferReviewReply $review, ?MemberReport $report): array
    {
        $form = ['form' => ReviewReportForm::name(), 'record' => self::record($review), 'opensIn' => AppScreen::SHEET];
        if ($report === null) {
            return [...$form, 'label' => (string) __(self::texts($review).'link'), 'icon' => self::FLAG];
        }

        return [
            ...$form,
            'label' => (string) __($review instanceof OfferReviewReply ? 'offer::report.reply.see' : 'auth::report.see'),
            'icon' => self::FLAG_FILLED,
            'style' => 'primary',
        ];
    }

    /**
     * Le même, dans le panneau de ce texte ; `null` pour son auteur, ou s'il ne peut pas le signaler.
     *
     * @return array<string, mixed>|null
     */
    public static function flag(?User $viewer, OfferReview|GuestReview|OfferReviewReply|null $review): ?array
    {
        if ($viewer === null || $review === null || Gate::forUser($viewer)->denies('report', $review)) {
            return null;
        }

        return ListItem::icon(...self::icon($review, self::of($viewer, $review)));
    }
}
