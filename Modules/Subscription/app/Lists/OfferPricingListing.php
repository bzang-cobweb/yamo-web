<?php

namespace Modules\Subscription\Lists;

/** « Tarifs » : les abonnements des offres (décision 2026-12-04-page-tarifs). */
class OfferPricingListing extends SubscriptionPricingListing
{
    public static function type(): string
    {
        return 'offer';
    }
}
