<?php

namespace Modules\Subscription\Enums;

/** Le moyen d'un paiement reçu hors de l'app, choisi à sa validation (décision 2026-12-03-abonnements). */
enum PaymentMethodEnum: string
{
    case ORANGE_MONEY = 'orange_money';
    case MTN_MOMO = 'mtn_momo';
    case BANK_TRANSFER = 'bank_transfer';
    case CASH = 'cash';
    case OTHER = 'other';

    public function label(): string
    {
        return __('subscription::subscription.methods.'.$this->value);
    }
}
