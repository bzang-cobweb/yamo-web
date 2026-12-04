<?php

namespace Modules\Subscription\Notifications;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\DatabaseNotification;
use Modules\Auth\Models\User;
use Modules\Notification\Contracts\NotificationFilter;
use Modules\Subscription\Enums\SubscriptionStatusEnum;

/**
 * Les notifications d'abonnement dans la liste « Notifications » (décision 2026-12-04-filtre-type-abonnement) :
 * - le filtre « Type » : « Abonnement », ses notifications (demande, validé, refusé) ;
 * - pour ce type, le filtre « Statut » commun : le statut que la notification annonce (« En attente de paiement »,
 *   « Validé », « Refusé »), lu dans ses données (`subscription_status`).
 * Ni pastille, ni titre recalculé, ni recherche à elle : son titre dit déjà l'étape, et la recherche passe par le titre de
 * l'offre ou le nom du partenaire (`offer_id`, `partner_id`).
 */
class SubscriptionNotificationFilter implements NotificationFilter
{
    /** La clé du type « Abonnement » dans le filtre « Type ». */
    public const SUBSCRIPTION = 'subscription';

    public function types(): array
    {
        return [self::SUBSCRIPTION => ['label' => __('subscription::subscription.label'), 'types' => [SubscriptionNotification::class]]];
    }

    /** La clé d'un statut dans le filtre « Statut » (`subscription_validated`), unique entre les modules. */
    public static function status(SubscriptionStatusEnum $status): string
    {
        return self::SUBSCRIPTION.'_'.$status->value;
    }

    public function statuses(): array
    {
        $statuses = [];
        foreach (SubscriptionStatusEnum::cases() as $status) {
            $statuses[self::status($status)] = ['label' => $status->label(), 'parent' => self::SUBSCRIPTION];
        }

        return $statuses;
    }

    public function tag(DatabaseNotification $notification): ?array
    {
        return null;
    }

    public function step(DatabaseNotification $notification, User $reader): ?string
    {
        return null;
    }

    public function title(DatabaseNotification $notification, User $reader): ?string
    {
        return null;
    }

    public function forReader(DatabaseNotification $notification, User $reader): ?array
    {
        return null;
    }

    public function prepare(array $notifications): void {}

    public function fields(User $user, array $filters = []): array
    {
        return [];
    }

    public function scope(array $filters): ?array
    {
        return null;
    }

    /** « Statut » : les notifications d'abonnement qui annoncent ce statut ; rien pour un statut d'un autre module. */
    public function apply(Builder $query, array $filters, User $user): void
    {
        $chosen = array_filter((array) ($filters['status'] ?? []), 'is_string');
        $values = [];
        foreach (SubscriptionStatusEnum::cases() as $status) {
            if (in_array(self::status($status), $chosen, true)) {
                $values[] = $status->value;
            }
        }
        if ($values !== []) {
            $query->where('type', SubscriptionNotification::class)->whereIn('data->subscription_status', $values);
        }
    }

    public function orSearch(Builder $query, string $term): void {}
}
