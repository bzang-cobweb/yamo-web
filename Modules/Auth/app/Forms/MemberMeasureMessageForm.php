<?php

namespace Modules\Auth\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Contracts\Auth\Authenticatable;
use Modules\Auth\Models\MemberMeasure;

/**
 * « Écrire » à l'équipe dans le fil d'un avertissement ou d'une annonce désactivée (contrat
 * 2026-12-21-mesures-d-un-signalement) : `?record={mesure}`, pour le membre visé seulement (sinon 404) ; un message,
 * envoyé à `POST /api/v1/member-measures/{measure}/messages`.
 */
final class MemberMeasureMessageForm extends Form
{
    private ?MemberMeasure $measure = null;

    public static function name(): string
    {
        return 'member.measure.message';
    }

    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return $user !== null;
    }

    public function forRecord(string $key): static
    {
        abort_unless(ctype_digit($key), 404);
        $measure = MemberMeasure::query()->find((int) $key) ?? abort(404);
        abort_unless((int) $measure->user_id === (int) $this->user?->getAuthIdentifier() && $measure->acceptsMessages(MemberMeasure::TOPIC), 404);
        $this->measure = $measure;

        return $this;
    }

    public function fields(): array
    {
        return [
            Field::textarea('message')
                ->label(__('auth::measure.thread.message'))
                ->hideLabel()
                ->placeholder(__('auth::measure.thread.placeholder'))
                ->required()
                ->maxLength(MemberReportForm::MESSAGE_MAX),
        ];
    }

    public function title(): string
    {
        return (string) __('auth::measure.thread.write_title');
    }

    public function fitsContent(): bool
    {
        return true;
    }

    public function submitLabel(): string
    {
        return (string) __('auth::measure.thread.send');
    }

    public function submission(): ?Submission
    {
        return $this->measure === null ? null : Submission::toRoute(
            'api.v1.member-measures.messages.store',
            SuccessAction::BACK,
            (string) __('auth::measure.thread.sent'),
            parameters: ['measure' => $this->measure->getKey()],
        );
    }
}
