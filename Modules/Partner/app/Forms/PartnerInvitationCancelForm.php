<?php

namespace Modules\Partner\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Support\Facades\Gate;
use Modules\Partner\Models\PartnerInvitation;

/**
 * « Annuler l'invitation » dans un panneau, à la hauteur de son contenu (décision 2026-12-17-annuler-invitation-en-panneau),
 * ouvert par le lien rouge de sa carte, dans « Invitations en attente » : `?record={invitation}` ; le contact invité, ce
 * qui change, puis « Annuler l'invitation » en rouge, envoyé à `DELETE /api/v1/partners/{partner}/invitations/{invitation}`.
 * Pour un administrateur du partenaire ; une invitation déjà traitée : 404.
 */
final class PartnerInvitationCancelForm extends Form
{
    private ?PartnerInvitation $invitation = null;

    public static function name(): string
    {
        return 'partner.invitation.cancel';
    }

    public function forRecord(string $key): static
    {
        abort_unless(ctype_digit($key), 404);
        $invitation = PartnerInvitation::query()->open()->with('partner')->find((int) $key) ?? abort(404);
        $partner = $invitation->partner ?? abort(404);
        Gate::forUser($this->user)->authorize('manageMembers', $partner);
        $this->invitation = $invitation;

        return $this;
    }

    public function fields(): array
    {
        return [];
    }

    /** Dans la barre du panneau : « Annuler l'invitation ». */
    public function navigationTitle(): string
    {
        return (string) __('partner::partner.invitation.cancel');
    }

    /** Le contact invité, en entier, comme sur sa carte. */
    public function title(): ?string
    {
        return $this->invitation?->displayContact();
    }

    /** Ce qui change : la personne ne pourra plus l'accepter. */
    public function description(): ?string
    {
        return (string) __('partner::partner.invitation.cancel_text');
    }

    public function fitsContent(): bool
    {
        return true;
    }

    public function submitLabel(): string
    {
        return (string) __('partner::partner.invitation.cancel');
    }

    /**
     * Envoyé, le panneau se ferme avec la liste des invitations qui le porte : « Membres », dessous, est relu (son lien
     * et son nombre d'invitations).
     */
    public function submission(): ?Submission
    {
        return $this->invitation === null ? null : Submission::toRoute('api.v1.partners.invitations.destroy', SuccessAction::CLOSE, (string) __('partner::partner.invitation.cancelled'), true, ['partner' => $this->invitation->partner_id, 'invitation' => $this->invitation->getKey()]);
    }
}
