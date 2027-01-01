<?php

namespace Modules\Offer\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\AppScreen;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\ListItem;
use Bza\Form\Support\Submission;
use Illuminate\Contracts\Auth\Authenticatable;
use Modules\Auth\Enums\MemberReportReasonEnum;
use Modules\Auth\Forms\MemberReportForm;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;
use Modules\Offer\Models\GuestReview;
use Modules\Offer\Models\OfferReview;
use Modules\Offer\Models\OfferReviewReply;
use Modules\Offer\Support\ReviewReport;

/**
 * « Signaler » un avis ou la réponse d'un annonceur, dans un panneau à la hauteur de son contenu (contrat
 * 2027-01-01-signaler-un-avis) : `?record={sorte}.{id}` ; le nom de son auteur sous le titre, le texte en lecture seule, un motif et un
 * message obligatoires ; envoyé à `POST /api/v1/reviews/{type}/{review}/report`. Le sien, ou un texte qu'il ne lit pas : 404.
 * Déjà signalé : « Mon signalement », à lire seulement, et « Ouvrir la discussion » (décision 2027-01-01-mon-signalement-en-panneau).
 */
final class ReviewReportForm extends Form
{
    private OfferReview|GuestReview|OfferReviewReply|null $review = null;

    /** Son signalement, déjà envoyé : le panneau le montre, à lire seulement. */
    private ?MemberReport $report = null;

    public static function name(): string
    {
        return 'offer.review.report';
    }

    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return $user instanceof User;
    }

    public function forRecord(string $key): static
    {
        [$type, $id] = array_pad(explode('.', $key, 2), 2, '');
        $review = ReviewReport::find($type, $id) ?? abort(404);
        abort_unless($this->user instanceof User && $this->user->can('report', $review), 404);
        $this->review = $review;
        $this->report = ReviewReport::of($this->user, $review);

        return $this;
    }

    public function fields(): array
    {
        if ($this->report !== null) {
            return $this->mine($this->report);
        }

        return [
            ...$this->reported($this->review?->comment),
            Field::radio('reason')
                ->label(__('auth::report.reason'))
                ->options(MemberReportReasonEnum::reviewOptions())
                ->required(),
            Field::textarea('message')
                ->label(__('auth::report.message'))
                ->help(__('offer::report.review.message_help'))
                ->maxLength(MemberReportForm::MESSAGE_MAX)
                ->required(),
        ];
    }

    /**
     * « Mon signalement » : où il en est, le texte tel qu'il était, le motif et le message envoyés.
     *
     * @return list<Field>
     */
    private function mine(MemberReport $report): array
    {
        return [
            Field::text('status')->label(__('auth::report.status'))->default($report->statusTag()['label'])->readonly(),
            ...$this->reported($report->review_text),
            Field::text('reason')->label(__('auth::report.reason'))->default($report->reason->label())->readonly(),
            Field::textarea('message')->label(__('auth::report.message'))->default((string) $report->message)->readonly(),
        ];
    }

    /**
     * Ce qui est signalé, à lire seulement : son texte seul, sans auteur ni note (décision 2027-01-01-titres-des-signalements) ;
     * rien pour un avis sans commentaire.
     *
     * @return list<Field>
     */
    private function reported(?string $text): array
    {
        $text = trim((string) $text);

        return $text === '' ? [] : [
            Field::textarea('reported')
                ->label(__(ReviewReport::texts($this->review).'reported'))
                ->default($text)
                ->readonly(),
        ];
    }

    public function navigationTitle(): string
    {
        if ($this->report !== null) {
            return (string) __('auth::report.mine.one');
        }

        return $this->review === null ? (string) __('auth::report.link') : (string) __(ReviewReport::texts($this->review).'title');
    }

    /** Le nom de son auteur, sous « Signaler un avis » ou « Signaler une réponse » (décision 2027-01-01-titres-des-signalements). */
    public function navigationSubtitle(): ?string
    {
        return $this->review?->user?->display_name;
    }

    public function description(): ?string
    {
        if ($this->report !== null) {
            // La même phrase que dans son fil, une fois traité ; jamais la mesure prise.
            return $this->report->handled_at === null ? null : (string) __('auth::report.thread.handled_text');
        }

        return $this->review === null ? null : (string) __(ReviewReport::texts($this->review).'description');
    }

    /** « Ouvrir la discussion » : son fil avec l'équipe, sur sa page (décision 2027-01-01-mon-signalement-en-panneau). */
    public function footerAction(): ?array
    {
        return $this->report === null ? null : ListItem::icon(label: (string) __('auth::report.mine.open'), link: $this->report->threadLink(), opensIn: AppScreen::PAGE);
    }

    public function hidesSubmit(): bool
    {
        return $this->report !== null;
    }

    public function fitsContent(): bool
    {
        return true;
    }

    public function submitLabel(): string
    {
        return (string) __('auth::report.submit');
    }

    public function submission(): ?Submission
    {
        return $this->review === null || $this->report !== null
            ? null
            : Submission::toRoute('api.v1.reviews.report', SuccessAction::CLOSE, (string) __('auth::report.sent'), parameters: ['type' => $this->review::reportType(), 'review' => $this->review->getKey()]);
    }
}
