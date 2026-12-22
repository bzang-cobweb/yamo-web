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
            'link' => self::link($user, $viewer),
        ];
    }

    /**
     * Le lien vers la page de `$member`, si `$viewer` a le droit de la voir (la garde `viewMember`, décision
     * 2026-12-07-visibilite-du-profil) ; sinon vide : le nom s'affiche sans lien. Suspendu ou supprimé, vide aussi : sa page ne s'ouvre
     * plus (décision 2026-12-22-membre-suspendu-sans-lien-profil).
     */
    public static function link(User $member, ?User $viewer): string
    {
        if (! $member->hasPage()) {
            return '';
        }

        return $viewer === null || Gate::forUser($viewer)->allows('viewMember', $member) ? '/members/'.$member->getKey() : '';
    }

    /**
     * Qui agit dans une notification : un compte du back-office (super administrateur, accès au back-office) porte
     * le nom de l'app (décision 2026-12-09-back-office-nom-app), sans photo ni page (décision 2026-12-04-acteur-administrateur) ; les autres, comme `from()`.
     *
     * @return array{id: string, name: string, initials: string, photo: string|null, online: bool, link: string}
     */
    public static function forNotification(User $user, ?User $viewer = null, bool $initials = true, bool $fullName = false): array
    {
        if (! self::isBackOffice($user)) {
            // Dans les messages, les initiales du nom d'utilisateur, celui qui s'affiche (décision
            // 2026-12-09-messages-initiales-nom) ; sans (`$initials` faux, hors d'un groupe), l'app montre une icône
            // d'utilisateur (décision 2026-12-09-icone-utilisateur). `$fullName` : « Prénom Nom » plutôt que le nom
            // d'utilisateur, entre membres d'un partenaire (décision 2026-12-14-fil-partenaire-prenom-nom).
            $actor = ['initials' => $initials ? self::nameInitials((string) $user->display_name) : ''] + self::from($user, $viewer);

            return $fullName && trim((string) $user->full_name) !== '' ? ['name' => (string) $user->full_name] + $actor : $actor;
        }

        return self::administrator((string) $user->getKey());
    }

    /** Un compte du back-office (super administrateur, accès au back-office) : il porte le nom de l'app, sans page. */
    public static function isBackOffice(User $user): bool
    {
        return $user->isSuperAdmin() || $user->checkPermissionTo(PermissionEnum::ACCESS_ADMIN->value);
    }

    /**
     * Le nom de l'app (« Stay », décision 2026-12-09-back-office-nom-app), sans photo ni page : un compte du back-office, ou l'équipe quand l'action n'a pas d'auteur
     * enregistré (la validation d'un partenaire, décision 2026-12-05-fil-equipe-administrateur) ; `$id` vide alors.
     *
     * @return array{id: string, name: string, initials: string, photo: string|null, online: bool, link: string}
     */
    public static function administrator(string $id = ''): array
    {
        $name = (string) config('app.name');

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

    /** « demo.visiteur1 » → « DV », « awa » → « A » : la première lettre de ses deux premiers mots, en majuscules. */
    public static function nameInitials(string $name): string
    {
        preg_match_all('/\p{L}+/u', $name, $words);

        return mb_strtoupper(implode('', array_map(fn (string $word): string => mb_substr($word, 0, 1), array_slice($words[0], 0, 2))));
    }
}
