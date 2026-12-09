<?php

namespace Modules\Subscription\Enums;

/**
 * Un abonnement (décision 2026-12-03-abonnements) : en attente de paiement, validé (la période est prolongée), refusé
 * (paiement non reçu ou non reconnu).
 */
enum SubscriptionStatusEnum: string
{
    case PENDING = 'pending';
    case VALIDATED = 'validated';
    case REFUSED = 'refused';

    /**
     * Les statuts à choisir dans un filtre, avec leur libellé.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $status): array => [$status->value => $status->label()])->all();
    }

    public function label(): string
    {
        return __('subscription::subscription.status.'.$this->value);
    }

    /** Sa couleur, pour une pastille : en attente orange, validé vert, refusé rouge. */
    public function tone(): string
    {
        return match ($this) {
            self::PENDING => 'warning',
            self::VALIDATED => 'success',
            self::REFUSED => 'danger',
        };
    }

    /** Sa couleur au back-office. */
    public function color(): string
    {
        return $this->tone();
    }
}
