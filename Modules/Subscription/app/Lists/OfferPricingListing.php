<?php

namespace Modules\Subscription\Lists;

/** « Tarifs » : les abonnements des offres (décision 2026-12-04-page-tarifs). */
class OfferPricingListing extends SubscriptionPricingListing
{
    public static function type(): string
    {
        return 'offer';
    }

    /** « Packs » : les abonnements des offres sont des packs (« renommer titre tarifs par packs ») ; ceux des partenaires restent « Tarifs ». */
    public function title(): string
    {
        return (string) __('subscription::subscription.pricing.offer_title');
    }
}
