<?php

namespace Modules\Partner\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Forms\Concerns\HasIdentifierField;
use Modules\Partner\Models\Partner;
use Modules\Partner\Models\PartnerInvitation;

/**
 * « Inviter un membre » (décision 2026-12-05-invitations-partenaire), par un administrateur du partenaire
 * (`?record={partenaire}`, `PartnerPolicy::manageMembers()`) : un e-mail ou un téléphone, comme à la connexion. La
 * réponse est toujours « Invitation envoyée », que le contact ait un compte ou non.
 */
class PartnerInviteForm extends Form
{
    use HasIdentifierField;

    private ?Partner $partner = null;

    public static function name(): string
    {
        return 'partner.invite';
    }

    public function forRecord(string $key): static
    {
        abort_unless(ctype_digit($key), 404);
        $partner = Partner::query()->whereKey((int) $key)->first() ?? abort(404);
        Gate::forUser($this->user)->authorize('manageMembers', $partner);
        $this->partner = $partner;

        return $this;
    }

    public function fields(): array
    {
        return $this->identifierFields();
    }

    /** « Inviter un membre » dans la barre, son nom dessous (décision 2026-12-18-partenaire-nom-sous-la-barre). */
    public function navigationTitle(): string
    {
        return (string) __('partner::partner.invitation.invite');
    }

    public function navigationSubtitle(): ?string
    {
        $name = trim((string) $this->partner?->getTranslation('name', app()->getLocale()));

        return $name === '' ? null : $name;
    }

    public function title(): ?string
    {
        return null;
    }

    /** « Elle recevra une invitation à rejoindre … ; son nom ne vous sera montré que si elle accepte. » */
    public function description(): ?string
    {
        return $this->partner === null ? null : (string) __('partner::partner.invitation.invite_description', [
            'partner' => (string) $this->partner->getTranslation('name', app()->getLocale()),
            'days' => PartnerInvitation::days(),
        ]);
    }

    /** Le texte aligné à gauche (décision 2026-12-18-inviter-membre-a-gauche). */
    public function titleAlign(): string
    {
        return 'start';
    }

    public function fitsContent(): bool
    {
        return true;
    }

    public function submission(): ?Submission
    {
        return $this->partner === null ? null : Submission::toRoute(
            'api.v1.partners.invitations.store',
            SuccessAction::BACK,
            __('partner::partner.invitation.sent'),
            parameters: ['partner' => $this->partner->getKey()],
        );
    }

    public function submitLabel(): string
    {
        return (string) __('partner::partner.invitation.send');
    }
}
