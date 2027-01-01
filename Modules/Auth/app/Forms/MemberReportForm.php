<?php

namespace Modules\Auth\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Contracts\Auth\Authenticatable;
use Modules\Auth\Enums\MemberReportReasonEnum;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;
use Modules\Auth\Services\MemberReportService;

/**
 * « Signaler » un membre, depuis sa page ou son panneau, dans un panneau à la hauteur de son contenu (décision
 * 2026-12-20-signaler-un-membre) : `?record={membre}` ; son nom sous le titre du panneau, un motif, un message, tous deux obligatoires ; envoyé à
 * `POST /api/v1/members/{member}/report`. Pas soi-même : 404.
 */
final class MemberReportForm extends Form
{
    /** Le message, obligatoire (« message obligatoire ») : 1000 caractères au plus. */
    public const MESSAGE_MAX = 1000;

    private ?User $member = null;

    /** Déjà signalé par ce compte : plus de formulaire, seulement où suivre son signalement. */
    private bool $alreadyReported = false;

    public static function name(): string
    {
        return 'member.report';
    }

    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return $user instanceof User;
    }

    public function forRecord(string $key): static
    {
        abort_unless(ctype_digit($key), 404);
        $member = User::query()->find((int) $key) ?? abort(404);
        abort_if($this->user !== null && $member->is($this->user), 404);
        $this->member = $member;
        // Une page restée à « Signaler » (pas rechargée) rouvre le formulaire : déjà signalé, il le dit au lieu de proposer
        // un second signalement, que le serveur refuserait (contrat 2026-12-20-suivi-des-signalements).
        $this->alreadyReported = $this->user instanceof User
            && app(MemberReportService::class)->find($this->user, MemberReport::targetOfMember((int) $member->getKey())) !== null;

        return $this;
    }

    public function fields(): array
    {
        if ($this->alreadyReported) {
            return [];
        }

        return [
            Field::radio('reason')
                ->label(__('auth::report.reason'))
                ->options(MemberReportReasonEnum::memberOptions())
                ->required(),
            Field::textarea('message')
                ->label(__('auth::report.message'))
                ->help(__('auth::report.message_help'))
                ->maxLength(self::MESSAGE_MAX)
                ->required(),
        ];
    }

    public function navigationTitle(): string
    {
        return (string) __('auth::report.title');
    }

    /** Le nom du membre signalé, sous « Signaler » dans la barre du panneau (« mettre nom membre comme sous-titre du panel »). */
    public function navigationSubtitle(): ?string
    {
        return $this->member === null ? null : (string) $this->member->display_name;
    }

    public function description(): ?string
    {
        return $this->alreadyReported ? null : (string) __('auth::report.description');
    }

    /** Déjà signalé : où suivre son signalement. */
    public function notice(): ?string
    {
        return $this->alreadyReported ? (string) __('auth::report.already_notice') : null;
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
        return $this->member === null || $this->alreadyReported
            ? null
            : Submission::toRoute('api.v1.members.report', SuccessAction::CLOSE, (string) __('auth::report.sent'), parameters: ['member' => $this->member->getKey()]);
    }
}
