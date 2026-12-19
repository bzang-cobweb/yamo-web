<?php

namespace Modules\Partner\Support;

use Bza\Form\Support\AppScreen;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Models\User;
use Modules\Partner\Forms\PartnerInvitationAnswerForm;
use Modules\Partner\Forms\PartnerInvitationDeclineForm;
use Modules\Partner\Models\PartnerInvitation;

/**
 * « Invitations en attente » (décision 2026-12-05-invitations-en-attente-liste) : un sous-menu du profil
 * (`/pages/invitations.received`), ouvert par le bouton du bas de « Mes partenaires ». Une ligne par invitation
 * ouverte reçue par le compte, de la plus ancienne à la plus récente : le nom du partenaire, « Expire le … » ; elle
 * ouvre son formulaire « Accepter » dans un panneau à sa hauteur, « Refuser » en lien dessous (décision
 * 2026-12-13-invitation-recue-formulaire) ; son sous-menu (`invitations.{id}`) reste pour les liens déjà envoyés : « Voir le partenaire » s'il peut voir sa fiche, « Accepter », « Refuser »
 * (décision 2026-12-09-contrat-sans-notifications : plus de page de notification). Sans invitation, une ligne
 * « Aucune invitation en attente. ».
 */
final class ReceivedInvitationsMenu
{
    /** Le préfixe du sous-menu. */
    public const PREFIX = 'invitations';

    /** Le sous-menu : `invitations.received`. */
    public const NAME = self::PREFIX.'.received';

    /** L'écran de l'app qui l'ouvre. */
    public static function link(): string
    {
        return AppScreen::page(self::NAME);
    }

    /** @return array<string, mixed>|null */
    public function resolve(User $user, string $rest): ?array
    {
        if (ctype_digit($rest)) {
            return $this->invitation($user, (int) $rest);
        }
        if ($rest !== 'received') {
            return null;
        }

        $locale = app()->getLocale();
        $rows = [];
        $invitations = PartnerInvitation::query()->open()->with('partner')->where('user_id', $user->getKey())->orderBy('id')->get();
        foreach ($invitations as $invitation) {
            if ($invitation->partner === null) {
                continue;
            }
            // Son formulaire « Accepter », dans un panneau à sa hauteur (décision 2026-12-13-invitation-recue-formulaire).
            $rows[] = [
                'key' => 'invitation-'.$invitation->getKey(),
                'label' => (string) $invitation->partner->getTranslation('name', $locale),
                'icon' => ['ios' => 'tray.and.arrow.down', 'android' => 'move_to_inbox'],
                'description' => (string) __('partner::partner.invitation.expires_on', ['date' => $invitation->expires_at->copy()->locale($locale)->isoFormat('ll')]),
                'form' => PartnerInvitationAnswerForm::name(),
                'record' => (string) $invitation->getKey(),
                'opens_in' => 'sheet',
            ];
        }
        if ($rows === []) {
            $rows[] = ['key' => 'none', 'label' => (string) __('partner::partner.invitation.received_none'), 'icon' => null, 'description' => null, 'info' => true];
        }

        return ['title' => (string) __('partner::partner.invitation.received'), 'data' => $rows];
    }

    /**
     * Une invitation ouverte du compte : voir le partenaire, l'accepter, la refuser.
     *
     * @return array<string, mixed>|null
     */
    private function invitation(User $user, int $id): ?array
    {
        $invitation = PartnerInvitation::query()->with('partner')->where('user_id', $user->getKey())->find($id);
        if (! $invitation instanceof PartnerInvitation || $invitation->partner === null) {
            return null;
        }
        $partner = $invitation->partner;
        // Répondue (on revient ici après « Accepter » ou « Refuser »), annulée ou expirée : une ligne le dit.
        if (! $invitation->isOpen()) {
            return [
                'title' => (string) $partner->getTranslation('name', app()->getLocale()),
                'data' => [['key' => 'closed', 'label' => (string) __('partner::partner.invitation.closed'), 'icon' => null, 'description' => null, 'info' => true]],
            ];
        }

        return [
            'title' => (string) $partner->getTranslation('name', app()->getLocale()),
            'data' => array_values(array_filter([
                Gate::forUser($user)->allows('view', $partner)
                    ? ['key' => 'partner', 'label' => (string) __('partner::partner.space.public'), 'icon' => ['ios' => 'building.2', 'android' => 'apartment'], 'description' => null, 'link' => '/partners/'.$partner->getKey()]
                    : null,
                // Leur formulaire par-dessus, dans un panneau ; le lien reste pour une app qui ne l'ouvre pas ainsi (décision
                // 2026-12-13-invitation-recue-en-panneau).
                ['key' => 'accept', 'label' => (string) __('partner::partner.invitation.accept'), 'icon' => ['ios' => 'checkmark.circle', 'android' => 'check_circle'], 'description' => (string) __('partner::partner.invitation.accept_description'), 'link' => AppScreen::form(PartnerInvitationAnswerForm::name(), $invitation->getKey()), 'form' => PartnerInvitationAnswerForm::name(), 'record' => (string) $invitation->getKey(), 'opens_in' => 'sheet'],
                ['key' => 'decline', 'label' => (string) __('partner::partner.invitation.decline'), 'icon' => ['ios' => 'xmark.circle', 'android' => 'cancel'], 'description' => (string) __('partner::partner.invitation.decline_description'), 'link' => AppScreen::form(PartnerInvitationDeclineForm::name(), $invitation->getKey()), 'form' => PartnerInvitationDeclineForm::name(), 'record' => (string) $invitation->getKey(), 'opens_in' => 'sheet'],
            ])),
        ];
    }
}
