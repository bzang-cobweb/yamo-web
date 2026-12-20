<?php

namespace Modules\Auth\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Contracts\Auth\Authenticatable;
use Modules\Auth\Models\MemberReport;

/**
 * « Écrire » à l'équipe dans le fil de son signalement (contrat 2026-12-20-suivi-des-signalements) : `?record={signalement}`,
 * pour son auteur seulement (sinon 404) ; un message, envoyé à `POST /api/v1/member-reports/{report}/messages`.
 */
final class MemberReportMessageForm extends Form
{
    private ?MemberReport $report = null;

    public static function name(): string
    {
        return 'member.report.message';
    }

    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return $user !== null;
    }

    public function forRecord(string $key): static
    {
        abort_unless(ctype_digit($key), 404);
        $report = MemberReport::query()->find((int) $key) ?? abort(404);
        abort_unless((int) $report->reporter_id === (int) $this->user?->getAuthIdentifier(), 404);
        $this->report = $report;

        return $this;
    }

    public function fields(): array
    {
        return [
            Field::textarea('message')
                ->label(__('auth::report.thread.message'))
                ->hideLabel()
                ->placeholder(__('auth::report.thread.placeholder'))
                ->required()
                ->maxLength(MemberReportForm::MESSAGE_MAX),
        ];
    }

    public function title(): string
    {
        return (string) __('auth::report.thread.write_title');
    }

    /** Le membre signalé, sous le titre. */
    public function subtitle(): ?string
    {
        return $this->report?->reported === null ? null : (string) $this->report->reported->display_name;
    }

    public function fitsContent(): bool
    {
        return true;
    }

    public function submitLabel(): string
    {
        return (string) __('auth::report.thread.send');
    }

    public function submission(): ?Submission
    {
        return $this->report === null ? null : Submission::toRoute(
            'api.v1.member-reports.messages.store',
            SuccessAction::BACK,
            (string) __('auth::report.thread.sent'),
            parameters: ['report' => $this->report->getKey()],
        );
    }
}
