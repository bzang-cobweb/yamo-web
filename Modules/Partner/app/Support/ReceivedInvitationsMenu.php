<?php

namespace Modules\Partner\Support;

use Modules\Auth\Models\User;
use Modules\Partner\Models\PartnerInvitation;

/**
 * « Invitations en attente » (décision 2026-12-05-invitations-en-attente-liste) : un sous-menu du profil
 * (`/profile/menu/invitations.received`), ouvert par le bouton du bas de « Mes partenaires ». Une ligne par invitation
 * ouverte reçue par le compte, de la plus ancienne à la plus récente : le nom du partenaire, « Expire le … » ; elle
 * ouvre la page de l'invitation, où il répond. Sans invitation, une ligne « Aucune invitation en attente. ».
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
        return '/profile/menu/'.self::NAME;
    }

    /** @return array<string, mixed>|null */
    public function resolve(User $user, string $rest): ?array
    {
        if ($rest !== 'received') {
            return null;
        }

        $locale = app()->getLocale();
        $rows = [];
        $invitations = PartnerInvitation::query()->open()->with('partner')->where('user_id', $user->getKey())->orderBy('id')->get();
        foreach ($invitations as $invitation) {
            $link = $invitation->notificationLink($user);
            if ($invitation->partner === null || $link === null) {
                continue;
            }
            $rows[] = [
                'key' => 'invitation-'.$invitation->getKey(),
                'label' => (string) $invitation->partner->getTranslation('name', $locale),
                'icon' => ['ios' => 'envelope', 'android' => 'mail'],
                'description' => (string) __('partner::partner.invitation.expires_on', ['date' => $invitation->expires_at->copy()->locale($locale)->isoFormat('ll')]),
                'link' => $link,
            ];
        }
        if ($rows === []) {
            $rows[] = ['key' => 'none', 'label' => (string) __('partner::partner.invitation.none'), 'icon' => null, 'description' => null, 'info' => true];
        }

        return ['title' => (string) __('partner::partner.invitation.pending'), 'data' => $rows];
    }
}
