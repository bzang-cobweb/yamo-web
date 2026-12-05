<?php

namespace Modules\Partner\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Contracts\Auth\Authenticatable;
use Modules\Auth\Models\User;
use Modules\Partner\Models\PartnerInvitation;

/**
 * Accepter l'invitation à rejoindre un partenaire, depuis sa page (décision 2026-12-05-invitations-partenaire) :
 * `?record=` est l'invitation, celle du compte et encore ouverte (404 sinon). Envoyée à
 * `POST /api/v1/partner-invitations/{invitation}/answer`, « accepter » déjà choisi ; « Refuser » est
 * `PartnerInvitationDeclineForm`.
 */
class PartnerInvitationAnswerForm extends Form
{
    public const ACCEPT = 'accept';

    public const DECLINE = 'decline';

    protected ?PartnerInvitation $invitation = null;

    public static function name(): string
    {
        return 'partner.invitation.accept';
    }

    /** La réponse que ce formulaire envoie. */
    protected function answer(): string
    {
        return self::ACCEPT;
    }

    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return $user instanceof User;
    }

    public function forRecord(string $key): static
    {
        abort_unless(ctype_digit($key), 404);
        $invitation = PartnerInvitation::query()->with('partner')->whereKey((int) $key)->first();
        if ($invitation === null || $invitation->partner === null || ! $this->user instanceof User || $invitation->user_id !== $this->user->getKey() || ! $invitation->isOpen()) {
            abort(404);
        }
        $this->invitation = $invitation;

        return $this;
    }

    public function fields(): array
    {
        return [Field::hidden('answer')->default($this->answer())];
    }

    /** Le nom du partenaire. */
    public function title(): string
    {
        return $this->invitation === null ? '' : (string) $this->invitation->partner->getTranslation('name', app()->getLocale());
    }

    public function navigationTitle(): ?string
    {
        return (string) __('partner::partner.invitation.'.$this->answer().'_title');
    }

    public function description(): ?string
    {
        return (string) __('partner::partner.invitation.'.$this->answer().'_description');
    }

    public function titleAlign(): string
    {
        return 'center';
    }

    public function fitsContent(): bool
    {
        return true;
    }

    public function submission(): ?Submission
    {
        return $this->invitation === null ? null : Submission::toRoute(
            'api.v1.partner-invitations.answer',
            SuccessAction::BACK,
            __('partner::partner.invitation.'.$this->answer().'_done'),
            parameters: ['invitation' => $this->invitation->getKey()],
        );
    }

    public function submitLabel(): string
    {
        return (string) __('partner::partner.invitation.'.$this->answer());
    }
}
