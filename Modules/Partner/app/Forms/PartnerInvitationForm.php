<?php

namespace Modules\Partner\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\FormAction;
use Bza\Form\Support\Submission;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Models\User;
use Modules\Partner\Models\Partner;
use Modules\Partner\Models\PartnerInvitation;

/**
 * Une invitation en attente, pour un administrateur du partenaire, dans un panneau (décision
 * 2026-12-05-invitations-partenaire) ; l'enregistrement « 12.7 » (le partenaire, puis l'invitation). Le contact saisi,
 * en entier (décision 2026-12-13-invitations-contact-entier), et l'expiration, à lire ; « Annuler l'invitation », en rouge, après confirmation. Jamais un nom.
 */
class PartnerInvitationForm extends Form
{
    private ?Partner $partner = null;

    private ?PartnerInvitation $invitation = null;

    public static function name(): string
    {
        return 'partner.invitation';
    }

    public static function record(PartnerInvitation $invitation): string
    {
        return $invitation->partner_id.'.'.$invitation->getKey();
    }

    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return $user instanceof User;
    }

    /** « 12.7 » : une invitation ouverte du partenaire, lue par un de ses administrateurs ; sinon 404. */
    public function forRecord(string $key): static
    {
        [$partnerKey, $invitationKey] = array_pad(explode('.', $key, 2), 2, null);
        $partner = ctype_digit((string) $partnerKey) ? Partner::query()->find((int) $partnerKey) : null;
        if ($partner === null || ! $this->user instanceof User || Gate::forUser($this->user)->denies('manageMembers', $partner)) {
            abort(404);
        }
        $invitation = ctype_digit((string) $invitationKey)
            ? PartnerInvitation::query()->open()->where('partner_id', $partner->getKey())->whereKey((int) $invitationKey)->first()
            : null;
        if ($invitation === null) {
            abort(404);
        }
        $this->partner = $partner;
        $this->invitation = $invitation;

        return $this;
    }

    public function fields(): array
    {
        $invitation = $this->invitation;
        if ($invitation === null) {
            return [];
        }

        return [
            Field::text('contact')->label(__('partner::partner.invitation.contact'))->default($invitation->displayContact())->readonly(),
            Field::text('expires_at')->label(__('partner::partner.invitation.expires'))->default($invitation->expires_at->copy()->locale(app()->getLocale())->isoFormat('ll'))->readonly(),
        ];
    }

    public function title(): string
    {
        return (string) __('partner::partner.invitation.pending_one');
    }

    public function titleAlign(): string
    {
        return 'center';
    }

    public function fitsContent(): bool
    {
        return true;
    }

    public function hidesSubmit(): bool
    {
        return true;
    }

    public function submitLabel(): string
    {
        return '';
    }

    /** Jamais envoyé (pas de bouton) ; l'app attend un envoi décrit pour afficher le formulaire. */
    public function submission(): Submission
    {
        return Submission::toRoute('api.v1.auth.me', SuccessAction::BACK, '');
    }

    /** @return list<FormAction> */
    public function afterSubmit(): array
    {
        if ($this->partner === null || $this->invitation === null) {
            return [];
        }

        return [
            FormAction::link(__('partner::partner.invitation.cancel'))
                ->key('cancel')
                ->confirm(__('partner::partner.invitation.cancel_confirm'))
                ->destructive()
                ->submission(Submission::toRoute('api.v1.partners.invitations.destroy', SuccessAction::BACK, __('partner::partner.invitation.cancelled'), destructive: true, parameters: ['partner' => $this->partner->getKey(), 'invitation' => $this->invitation->getKey()])),
        ];
    }
}
