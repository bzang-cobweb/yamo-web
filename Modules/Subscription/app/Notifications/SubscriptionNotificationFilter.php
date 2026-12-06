<?php

namespace Modules\Subscription\Notifications;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\DatabaseNotification;
use Modules\Auth\Models\User;
use Modules\Notification\Contracts\NotificationFilter;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Support\SubscribableTypes;
use Modules\Subscription\Support\SubscriptionThreads;

/**
 * Les notifications d'abonnement dans la liste « Notifications » (décision 2026-12-04-filtre-type-abonnement) :
 * - le filtre « Type » : « Abonnement », ses notifications (demande, validé, refusé) ;
 * - pour ce type, le filtre « Statut » commun : le statut que la notification annonce (« En attente de paiement »,
 *   « Validé », « Refusé »), lu dans ses données (`subscription_status`).
 * - dans son fil, chaque étape avec l'abonnement (« Demande d'abonnement · 3 mois · 13 500 FCFA », décision
 *   2026-12-04-fil-abonnement-etapes), une demande avec la fin d'alors (« · expire le 4 déc. 2026 »), validé avec sa fin (« · jusqu'au 4 mars 2027 ») ;
 * - sur la carte d'un message, la pastille du statut réel de son abonnement (décision 2026-12-04-message-statut-reel) ;
 * - sur chaque carte, la pastille du statut annoncé (décision 2026-12-04-pastille-abonnement).
 * Ni titre recalculé, ni recherche à elle : son titre dit déjà l'étape, et la recherche passe par le titre de
 * l'offre ou le nom du partenaire (`offer_id`, `partner_id`).
 */
class SubscriptionNotificationFilter implements NotificationFilter
{
    /** @var array<int, SubscriptionStatusEnum|string|null> Le statut des abonnements déjà lus, par identifiant. */
    private array $statuses = [];

    /**
     * Un type « Abonnement » par sujet abonnable : `offer_subscription`, `partner_subscription`, chacun sous son sujet
     * (« Offre », « Partenaire ») et limité à son fil `subscription:{type}:` (décision 2026-12-06-filtre-offre-ou-partenaire).
     */
    public static function typeKey(string $subscribable): string
    {
        return $subscribable.'_subscription';
    }

    public function types(): array
    {
        // Ses notifications et ses messages (décision 2026-12-04-messages-abonnement).
        $types = [];
        foreach (app(SubscribableTypes::class)->keys() as $subscribable) {
            $types[self::typeKey($subscribable)] = [
                'label' => __('subscription::subscription.label'),
                'types' => [SubscriptionNotification::class, SubscriptionMessageReceived::class],
                'subject' => $subscribable,
                'threads' => [SubscriptionThreads::PREFIX.$subscribable.':'],
            ];
        }

        return $types;
    }

    /** Pas de sujet à lui : ses types vont sous l'offre ou le partenaire. */
    public function subjects(): array
    {
        return [];
    }

    /** La clé d'un statut dans le filtre « Statut » (`partner_subscription_validated`), unique entre les modules. */
    public static function status(SubscriptionStatusEnum $status, string $subscribable): string
    {
        return self::typeKey($subscribable).'_'.$status->value;
    }

    public function statuses(): array
    {
        $statuses = [];
        foreach (app(SubscribableTypes::class)->keys() as $subscribable) {
            foreach (SubscriptionStatusEnum::cases() as $status) {
                $statuses[self::status($status, $subscribable)] = ['label' => $status->label(), 'parent' => self::typeKey($subscribable)];
            }
        }

        return $statuses;
    }

    /**
     * La pastille du statut annoncé (« En attente de paiement » en orange, « Validé » en vert, « Refusé » en rouge),
     * comme pour un partenaire (décision 2026-12-04-pastille-abonnement) ; `null` pour une autre notification.
     */
    public function tag(DatabaseNotification $notification): ?array
    {
        // Un message : le statut réel de son abonnement, lu à l'affichage (décision 2026-12-04-message-statut-reel).
        if ($notification->getAttribute('type') === SubscriptionMessageReceived::class) {
            $id = (int) (((array) $notification->data)['subscription_id'] ?? 0);
            $this->statuses[$id] ??= UserSubscription::query()->whereKey($id)->value('status');
            $status = $this->statuses[$id] instanceof SubscriptionStatusEnum ? $this->statuses[$id] : SubscriptionStatusEnum::tryFrom((string) $this->statuses[$id]);

            return $status === null ? null : ['label' => $status->label(), 'tone' => $status->tone()];
        }
        if ($notification->getAttribute('type') !== SubscriptionNotification::class) {
            return null;
        }
        $status = SubscriptionStatusEnum::tryFrom((string) (((array) $notification->data)['subscription_status'] ?? ''));

        return $status === null ? null : ['label' => $status->label(), 'tone' => $status->tone()];
    }

    /**
     * Une étape de son fil : son titre, puis l'abonnement, « Demande d'abonnement · 3 mois · 13 500 FCFA » (décision
     * 2026-12-04-fil-abonnement-etapes) ; l'abonnement disparu, son titre seul.
     */
    public function step(DatabaseNotification $notification, User $reader): ?string
    {
        // Un message : « Message » (sa bulle montre son texte).
        if ($notification->getAttribute('type') === SubscriptionMessageReceived::class) {
            return (string) __('subscription::subscription.message.title');
        }
        if ($notification->getAttribute('type') !== SubscriptionNotification::class) {
            return null;
        }
        $data = (array) $notification->data;
        // L'étape (« Demande d'abonnement », « Abonnement validé », « Abonnement refusé ») : la carte ne dit que le type
        // (décision 2026-12-04-carte-type-abonnement) ; une ancienne notification, d'après le statut annoncé.
        $step = $data['step'] ?? match ($data['subscription_status'] ?? null) {
            SubscriptionStatusEnum::VALIDATED->value => SubscriptionNotification::VALIDATED,
            SubscriptionStatusEnum::REFUSED->value => SubscriptionNotification::REFUSED,
            default => SubscriptionNotification::REQUESTED,
        };
        $title = (string) __('subscription::subscription.notify.'.$step.'.title');
        $subscription = UserSubscription::query()->find($data['subscription_id'] ?? 0);
        if ($subscription === null) {
            return $title;
        }
        $locale = app()->getLocale();
        $amount = $subscription->amount > 0 ? $subscription->formattedAmount($locale) : (string) __('subscription::subscription.free', [], $locale);

        $parts = [$title, (string) trans_choice('subscription::subscription.months', $subscription->months, ['count' => $subscription->months], $locale), $amount];
        // Une demande : sans date d'expiration (décision 2026-12-05-demande-abonnement-sans-expiration).
        // Validé : jusqu'à quand il est affiché (décision 2026-12-04-fil-abonnement-etapes).
        if (($data['subscription_status'] ?? null) === SubscriptionStatusEnum::VALIDATED->value && $subscription->expires_at !== null) {
            $parts[] = (string) __('subscription::subscription.notify.until', ['date' => $subscription->expires_at->copy()->locale($locale)->isoFormat('ll')], $locale);
        }

        return implode(' · ', $parts);
    }

    /**
     * « Abonnement · Offre », « Abonnement · Partenaire » : la carte et la page disent ce que l'abonnement fait afficher,
     * d'après son fil `subscription:{type}:{id}` (décision 2026-12-06-carte-abonnement-type) ; un fil inconnu : le titre
     * enregistré.
     */
    public function title(DatabaseNotification $notification, User $reader): ?string
    {
        if (! in_array($notification->getAttribute('type'), [SubscriptionNotification::class, SubscriptionMessageReceived::class], true)) {
            return null;
        }
        $thread = (string) $notification->getAttribute('thread');

        return str_starts_with($thread, SubscriptionThreads::PREFIX) ? SubscriptionNotification::cardTitle($thread) : null;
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

    /** « Statut » : les notifications d'abonnement qui annoncent ce statut ; rien pour un statut d'un autre module. */
    public function apply(Builder $query, array $filters, User $user): void
    {
        $chosen = array_filter((array) ($filters['status'] ?? []), 'is_string');
        $values = [];
        foreach (app(SubscribableTypes::class)->keys() as $subscribable) {
            foreach (SubscriptionStatusEnum::cases() as $status) {
                if (in_array(self::status($status, $subscribable), $chosen, true)) {
                    $values[] = $status->value;
                }
            }
        }
        if ($values !== []) {
            $query->where('type', SubscriptionNotification::class)->whereIn('data->subscription_status', $values);
        }
    }

    public function orSearch(Builder $query, string $term): void {}
}
