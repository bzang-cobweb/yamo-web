<?php

namespace Modules\Partner\Notifications;

use Bza\Form\Support\ContainsSearch;
use Bza\Form\Support\Locales;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\DatabaseNotification;
use Modules\Auth\Models\User;
use Modules\Notification\Contracts\NotificationFilter;
use Modules\Partner\Enums\PartnerStatusEnum;
use Modules\Partner\Models\Partner;
use Modules\Partner\Models\PartnerInvitation;

/**
 * Les notifications des partenaires dans la liste « Notifications » (décisions
 * 2026-11-24-partenaires-notifications-filtre et 2026-11-24-partenaire-notification-par-statut) :
 * - le filtre « Type » : « Partenaire », toutes ses notifications, une classe par statut (décision
 *   2026-11-24-notifications-types-reservation-partenaire) ;
 * - pour ces types, le filtre « Statut » commun : le statut que la notification annonce (sa classe) ;
 * - la pastille du statut notifié sur chaque carte, et son titre dans la langue du lecteur ;
 * - la recherche, dans le nom du partenaire.
 */
class PartnerNotificationFilter implements NotificationFilter
{
    /** La clé du groupe « Partenaire » dans le filtre « Type » : tous les statuts. */
    public const PARTNER = 'partner';

    /** Le type « Membres » : invitations et arrivées (décision 2026-12-06-filtre-offre-ou-partenaire). */
    public const MEMBERS = 'partner_members';

    /**
     * Le préfixe du fil d'un partenaire, lu par tous ses comptes : `partner:group:` (`partner:group:5`, décisions
     * 2026-11-24-notifications-fil-de-groupe et 2026-11-26-prefixes-de-fil-des-filtres).
     */
    public static function partnerThreadPrefix(): string
    {
        return self::PARTNER.':group:';
    }

    public function types(): array
    {
        // Sous « Partenaire » (décision 2026-12-06-filtre-offre-ou-partenaire) : « Validation », ses statuts ; « Membres »,
        // les invitations et les arrivées ; son « Abonnement » vient du module des abonnements.
        return [
            self::PARTNER => ['label' => __('partner::partner.space.validation'), 'types' => PartnerStatusEnum::notifications(), 'subject' => self::PARTNER, 'page_label' => (string) __('partner::partner.notify.filter_type')],
            self::MEMBERS => ['label' => __('partner::partner.member.members'), 'types' => [PartnerInvitationReceived::class, PartnerMemberJoined::class], 'subject' => self::PARTNER, 'page_label' => (string) __('partner::partner.notify.filter_type')],
        ];
    }

    /** « Partenaire » dans le filtre « Concerne » (décision 2026-12-06-filtre-offre-ou-partenaire). */
    public function subjects(): array
    {
        return [self::PARTNER => (string) __('partner::partner.notify.filter_type')];
    }

    /** La clé d'un statut dans le filtre « Statut » (`partner_published`). */
    public static function status(PartnerStatusEnum $status): string
    {
        return self::PARTNER.'_'.$status->value;
    }

    /** La pastille du statut notifié (« En validation », « Publié »…). */
    public function tag(DatabaseNotification $notification): ?array
    {
        // Une invitation : son statut (« En attente », « Acceptée »…, décision 2026-12-05-invitations-partenaire).
        if ($notification->getAttribute('type') === PartnerInvitationReceived::class) {
            return PartnerInvitation::query()->find(((array) $notification->data)['invitation_id'] ?? 0)?->statusTag();
        }

        $status = PartnerStatusEnum::fromNotification($notification->getAttribute('type'));
        if ($status === null) {
            return null;
        }

        return ['label' => $status->label(), 'tone' => $status->tone()];
    }

    /** L'étape d'une demande dans son suivi (« Partenaire modifié », « Partenaire accepté »), dans la langue du lecteur. */
    public function step(DatabaseNotification $notification, User $reader): ?string
    {
        // Une étape d'un statut : son détail (« Partenaire modifié ») ; sa carte ne dit que « Partenaire » (décision
        // 2026-12-05-carte-partenaire-titre-statut).
        $detailed = $this->detailedTitle($notification);

        return $detailed ?? $this->title($notification, $reader);
    }

    /** Le titre de sa carte, dans la langue du lecteur : « Partenaire » (statuts), « Message », « Partenaire invitation » ; `null` pour une autre notification. */
    public function title(DatabaseNotification $notification, User $reader): ?string
    {
        // Un message dans son fil (décision 2026-11-27-partenaire-messages).
        if ($notification->getAttribute('type') === PartnerMessageReceived::class) {
            return (string) __('partner::partner.message.title');
        }
        if ($notification->getAttribute('type') === PartnerInvitationReceived::class) {
            return (string) __('partner::partner.invitation.card_title');
        }
        if ($notification->getAttribute('type') === PartnerMemberJoined::class) {
            return (string) __('partner::partner.invitation.joined_title');
        }

        // Une notification d'un statut : « Partenaire », suivi de sa pastille (décision 2026-12-05-carte-partenaire-titre-statut).
        return PartnerStatusEnum::fromNotification($notification->getAttribute('type')) === null ? null : PartnerNotification::cardTitle();
    }

    /** « Partenaire accepté », « Partenaire modifié »…, l'étape d'une notification d'un statut ; `null` pour une autre. */
    private function detailedTitle(DatabaseNotification $notification): ?string
    {
        $status = PartnerStatusEnum::fromNotification($notification->getAttribute('type'));
        if ($status === null) {
            return null;
        }

        $data = (array) $notification->data;
        $action = $data['action'] ?? null;
        // Une ancienne notification : `created` (vrai : ajouté, faux : modifié).
        if (! is_string($action) && is_bool($data['created'] ?? null)) {
            $action = $data['created'] ? PartnerNotification::CREATED : PartnerNotification::UPDATED;
        }

        return PartnerNotification::title($status, is_string($action) ? $action : null);
    }

    /**
     * Une notification du fil d'un partenaire que le lecteur n'a pas reçue (sa propre action, ou celle d'un autre de
     * ses comptes) : rédigée pour lui, dans sa langue, à partir du partenaire (décision
     * 2026-11-24-notifications-fil-de-groupe) ; `null` si le partenaire n'existe plus.
     */
    public function forReader(DatabaseNotification $notification, User $reader): ?array
    {
        $data = (array) $notification->data;
        $partner = Partner::query()->find($data['partner_id'] ?? null);
        if ($partner === null) {
            return null;
        }

        // Un nouveau membre : le même pour tous, dans la langue du lecteur (décision 2026-12-05-invitation-acceptee-administrateurs).
        if ($notification->getAttribute('type') === PartnerMemberJoined::class) {
            $member = User::query()->find($notification->getAttribute('user_id'));

            $inviterId = $data['inviter_id'] ?? null;

            return PartnerMemberJoined::data($partner, (string) $member?->full_name, $inviterId === null ? null : User::query()->find($inviterId));
        }

        // Un message : le même pour tous, dans la langue du lecteur (décision 2026-11-27-partenaire-messages).
        if ($notification->getAttribute('type') === PartnerMessageReceived::class) {
            return PartnerMessageReceived::data($partner, (string) ($data['message'] ?? ''));
        }

        $status = PartnerStatusEnum::fromNotification($notification->getAttribute('type'));
        if ($status === null) {
            return null;
        }

        $actorId = $notification->getAttribute('user_id');
        $actor = $actorId === null ? null : User::query()->find($actorId);
        $action = $data['action'] ?? null;

        return PartnerNotification::for($partner, $status, is_string($action) ? $action : null, $actor?->getKey(), (string) $actor?->full_name)->toArray($reader);
    }

    public function prepare(array $notifications): void {}

    /**
     * Les statuts d'un partenaire, dans le filtre « Statut » commun, pour les types d'un partenaire : le statut que la
     * notification annonce (décision 2026-11-24-notifications-types-groupes-statut).
     */
    public function statuses(): array
    {
        $statuses = [];
        foreach (PartnerStatusEnum::cases() as $status) {
            // Plus « En attente de paiement » (décision 2026-12-04-partenaire-pastille-sans-paiement).
            if ($status === PartnerStatusEnum::AWAITING_PAYMENT) {
                continue;
            }
            $statuses[self::status($status)] = ['label' => $status->label(), 'parent' => self::PARTNER];
        }

        return $statuses;
    }

    /** Aucun filtre caché ne restreint la vue (décision 2026-12-02-notifications-espace-proprietaire). */
    public function scope(array $filters): ?array
    {
        return null;
    }

    public function fixedType(array $filters): ?string
    {
        return null;
    }

    public function pageTitle(array $filters): ?string
    {
        return null;
    }

    public function pageCount(array $filters, int $total): ?string
    {
        return null;
    }

    public function fields(User $user, array $filters = []): array
    {
        return [];
    }

    /** « Statut » : les notifications de ce statut, sa classe ; rien pour un statut d'un autre module. */
    public function apply(Builder $query, array $filters, User $user): void
    {
        // Un ou plusieurs statuts, en puces (décision 2026-11-26-filtres-statut-location-en-puces) ; ceux d'un autre module
        // sont ignorés ici.
        $chosen = array_filter((array) ($filters['status'] ?? []), 'is_string');
        $types = [];
        foreach (PartnerStatusEnum::cases() as $status) {
            if (in_array(self::status($status), $chosen, true)) {
                $types[] = $status->notification();
            }
        }
        if ($types !== []) {
            $query->whereIn('type', $types);
        }
    }

    public function orSearch(Builder $query, string $term): void
    {
        $ids = Partner::query()
            ->where(fn (Builder $names) => ContainsSearch::orWhere($names, array_map(fn (string $locale): string => "name->{$locale}", Locales::values()), $term))
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();

        if ($ids !== []) {
            $query->orWhereIn('data->partner_id', $ids);
        }
    }
}
