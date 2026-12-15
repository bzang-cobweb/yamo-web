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

    /**
     * En tête : à quoi sert un pack, à la place de « Un abonnement payé et validé pour être affiché. » ; sans le type
     * « Offres » au-dessus, que le titre « Packs » dit déjà (« ne plus afficher le type de l'abonnement »).
     */
    public function headingFor(array $filters, ?string $search = null): ?array
    {
        return ['title' => null, 'subtitle' => (string) __('subscription::subscription.pricing.offer_intro')];
    }
}
