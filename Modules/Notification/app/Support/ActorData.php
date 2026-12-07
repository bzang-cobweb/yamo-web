<?php

namespace Modules\Notification\Support;

use App\Support\MediaUrl;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Enums\PermissionEnum;
use Modules\Auth\Models\User;

/**
 * Qui agit, tel que l'app l'affiche en tête d'une carte (décision
 * 2026-11-19-carte-notification) : photo, nom, initiales, en ligne, sa page. Sans
 * coordonnées (décision 2026-11-20-sans-coordonnees).
 * Le même dans une notification et dans le calendrier d'une offre.
 */
final class ActorData
{
    /**
     * @return array{id: string, name: string, initials: string, photo: string|null, online: bool, link: string}
     */
    public static function from(User $user, ?User $viewer = null): array
    {
        return [
            'id' => (string) $user->getKey(),
            // Le nom d'utilisateur, à défaut le prénom (décision 2026-12-07-nom-affiche-membre).
            'name' => (string) $user->display_name,
            'initials' => (string) $user->initials,
            'photo' => MediaUrl::onRequestHost($user->publicAvatarUrl('list')),
            'online' => (bool) $user->is_online,
            'link' => $viewer === null ? '/members/'.$user->getKey() : self::link($user, $viewer),
        ];
    }

    /**
     * Le lien vers la page de `$member`, si `$viewer` a le droit de la voir (la garde `viewMember`, décision
     * 2026-12-07-visibilite-du-profil) ; sinon vide : le nom s'affiche sans lien.
     */
    public static function link(User $member, User $viewer): string
    {
        return Gate::forUser($viewer)->allows('viewMember', $member) ? '/members/'.$member->getKey() : '';
    }

    /**
     * Qui agit dans une notification : un compte du back-office (super administrateur, accès au back-office) est
     * « Administrateur », sans photo ni page (décision 2026-12-04-acteur-administrateur) ; les autres, comme `from()`.
     *
     * @return array{id: string, name: string, initials: string, photo: string|null, online: bool, link: string}
     */
    public static function forNotification(User $user, ?User $viewer = null): array
    {
        if (! $user->isSuperAdmin() && ! $user->checkPermissionTo(PermissionEnum::ACCESS_ADMIN->value)) {
            return self::from($user, $viewer);
        }

        return self::administrator((string) $user->getKey());
    }

    /**
     * « Administrateur », sans photo ni page : un compte du back-office, ou l'équipe quand l'action n'a pas d'auteur
     * enregistré (la validation d'un partenaire, décision 2026-12-05-fil-equipe-administrateur) ; `$id` vide alors.
     *
     * @return array{id: string, name: string, initials: string, photo: string|null, online: bool, link: string}
     */
    public static function administrator(string $id = ''): array
    {
        $name = (string) __('notification::notification.administrator');

        return [
            'id' => $id,
            'name' => $name,
            'initials' => mb_strtoupper(mb_substr($name, 0, 1)),
            'photo' => null,
            'online' => false,
            // Pas de page : le lien ne mène nulle part dans l'app.
            'link' => '',
        ];
    }
}
