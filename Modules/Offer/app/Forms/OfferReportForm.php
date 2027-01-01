<?php

namespace Modules\Offer\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Contracts\Auth\Authenticatable;
use Modules\Auth\Enums\MemberReportReasonEnum;
use Modules\Auth\Forms\MemberReportForm;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;
use Modules\Auth\Services\MemberReportService;
use Modules\Offer\Models\Offer;

/**
 * « Signaler l'annonce », depuis le bas de sa fiche, dans un panneau à la hauteur de son contenu (contrat
 * 2026-12-21-signaler-une-annonce) : `?record={annonce}` ; son titre sous « Signaler », un motif d'annonce et un message,
 * tous deux obligatoires ; envoyé à `POST /api/v1/offers/{offer}/report`. Son annonceur, ou une annonce que les autres ne
 * voient pas : 404. Déjà signalée par ce compte : où suivre son signalement.
 */
final class OfferReportForm extends Form
{
    private ?Offer $offer = null;

    private bool $alreadyReported = false;

    public static function name(): string
    {
        return 'offer.report';
    }

    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return $user instanceof User;
    }

    public function forRecord(string $key): static
    {
        abort_unless(ctype_digit($key), 404);
        $offer = Offer::query()->find((int) $key) ?? abort(404);
        abort_unless($this->user instanceof User && $this->user->can('report', $offer), 404);
        $this->offer = $offer;
        $this->alreadyReported = self::reportOf($this->user, $offer) !== null;

        return $this;
    }

    /** Le signalement de cette annonce par ce compte, s'il l'a déjà signalée. */
    public static function reportOf(User $user, Offer $offer): ?MemberReport
    {
        return app(MemberReportService::class)->find($user, MemberReport::targetOfOffer((int) $offer->getKey()));
    }

    public function fields(): array
    {
        if ($this->alreadyReported) {
            return [];
        }

        return [
            Field::radio('reason')
                ->label(__('auth::report.reason'))
                ->options(MemberReportReasonEnum::offerOptions())
                ->required(),
            Field::textarea('message')
                ->label(__('auth::report.message'))
                ->help(__('offer::report.message_help'))
                ->maxLength(MemberReportForm::MESSAGE_MAX)
                ->required(),
        ];
    }

    public function navigationTitle(): string
    {
        return (string) __('offer::report.title');
    }

    /** Le titre de l'annonce, sous « Signaler ». */
    public function navigationSubtitle(): ?string
    {
        return $this->offer === null ? null : (string) $this->offer->getTranslation('title', app()->getLocale());
    }

    public function description(): ?string
    {
        return $this->alreadyReported ? null : (string) __('offer::report.description');
    }

    public function notice(): ?string
    {
        return $this->alreadyReported ? (string) __('offer::report.already_notice') : null;
    }

    public function hidesSubmit(): bool
    {
        return $this->alreadyReported;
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
        return $this->offer === null || $this->alreadyReported
            ? null
            : Submission::toRoute('api.v1.offers.report', SuccessAction::CLOSE, (string) __('auth::report.sent'), parameters: ['offer' => $this->offer->getKey()]);
    }
}
