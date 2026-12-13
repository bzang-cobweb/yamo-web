<?php

namespace Modules\Partner\Forms;

use App\Support\MediaUrl;
use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\FormAction;
use Bza\Form\Support\Submission;
use Illuminate\Contracts\Auth\Authenticatable;
use Modules\Auth\Models\User;
use Modules\Partner\Models\PartnerInvitation;

/**
 * Accepter l'invitation à rejoindre un partenaire, depuis sa page (décision 2026-12-05-invitations-partenaire) :
 * `?record=` est l'invitation, celle du compte et encore ouverte (404 sinon). Envoyée à
 * `POST /api/v1/partner-invitations/{invitation}/answer`, « accepter » déjà choisi ; « Refuser » est
 * `PartnerInvitationDeclineForm`.
 *
 * Ouvert en panneau depuis « Invitations reçues », à la hauteur de son contenu (décision
 * 2026-12-13-invitation-recue-formulaire), titré « Invitation reçue » : en tête le logo du partenaire, son nom et son slogan ; dessous ce
 * que l'accepter implique, le bouton « Accepter », puis le lien rouge « Refuser », envoyé après confirmation.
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

    /** Le nom du partenaire ; pour l'accepter, il est sous son logo (`avatar`). */
    public function title(): string
    {
        return $this->invitation === null || $this->answer() === self::ACCEPT ? '' : $this->partnerName();
    }

    /** Pour l'accepter : « Invitation reçue » (décision 2026-12-13-invitation-recue-formulaire). */
    public function navigationTitle(): ?string
    {
        return (string) __('partner::partner.invitation.'.($this->answer() === self::ACCEPT ? 'join' : $this->answer()).'_title');
    }

    /** Pour l'accepter : « Expire le 27 déc. 2026 » sous « Invitation reçue » (décision 2026-12-13-panneau-sous-titre). */
    public function navigationSubtitle(): ?string
    {
        if ($this->invitation === null || $this->answer() !== self::ACCEPT) {
            return null;
        }

        return (string) __('partner::partner.invitation.expires_on', ['date' => $this->invitation->expires_at->copy()->locale(app()->getLocale())->isoFormat('ll')]);
    }

    /** Pour l'accepter : le logo du partenaire, carré, son nom dessous, puis son slogan s'il en a un. */
    public function avatar(): ?array
    {
        if ($this->invitation === null || $this->answer() !== self::ACCEPT) {
            return null;
        }

        return [
            'name' => $this->partnerName(),
            'initials' => '',
            'photo' => MediaUrl::onRequestHost($this->invitation->partner->logoUrl('list')),
            'online' => false,
            'shape' => 'square',
            // Son slogan dessous, s'il en a un (décision 2026-12-13-invitation-recue-formulaire).
            'subtitle' => filled($slogan = $this->invitation->partner->getTranslation('slogan', app()->getLocale())) ? (string) $slogan : null,
        ];
    }

    /** Pour l'accepter : « Refuser », un lien rouge, envoyé après confirmation ; le panneau se ferme. */
    public function afterSubmit(): array
    {
        if ($this->invitation === null || $this->answer() !== self::ACCEPT) {
            return [];
        }

        return [
            FormAction::link(__('partner::partner.invitation.decline'))
                ->key('decline')
                ->confirm(__('partner::partner.invitation.decline_description'))
                ->destructive()
                ->submission(Submission::toRoute('api.v1.partner-invitations.answer', SuccessAction::BACK, __('partner::partner.invitation.decline_done'), destructive: true, parameters: ['invitation' => $this->invitation->getKey()]))
                ->body(['answer' => self::DECLINE]),
        ];
    }

    private function partnerName(): string
    {
        return (string) $this->invitation?->partner?->getTranslation('name', app()->getLocale());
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

    /** Pour l'accepter : « Accepter » dans le contenu, pas dans la barre du bas (décision 2026-12-13-invitation-recue-formulaire). */
    public function submitInline(): bool
    {
        return $this->answer() === self::ACCEPT;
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
