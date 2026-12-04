<?php

namespace Modules\Subscription\Lists;

/** « Tarifs » : les abonnements des partenaires (décision 2026-12-04-page-tarifs). */
class PartnerPricingListing extends SubscriptionPricingListing
{
    public static function type(): string
    {
        return 'partner';
    }
}
