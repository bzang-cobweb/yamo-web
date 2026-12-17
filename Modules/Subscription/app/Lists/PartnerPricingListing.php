<?php

namespace Modules\Subscription\Lists;

/**
 * « Abonnements » : les abonnements des partenaires (décision 2026-12-04-page-tarifs), plus « Tarifs » (décision
 * 2026-12-17-tarifs-partenaires-abonnements).
 */
class PartnerPricingListing extends SubscriptionPricingListing
{
    public static function type(): string
    {
        return 'partner';
    }

    public function title(): string
    {
        return __('subscription::subscription.pricing.partner_menu');
    }

    /**
     * En tête : à quoi sert un abonnement et son paiement, le texte des formules d'un partenaire, à la place de « Un
     * abonnement payé et validé pour être affiché. » ; sans le type « Partenaires » au-dessus, comme « Packs » (décision
     * 2026-12-17-tarifs-partenaires-abonnements).
     */
    public function headingFor(array $filters, ?string $search = null): ?array
    {
        return ['title' => null, 'subtitle' => (string) __('subscription::subscription.form.partner_intro')];
    }
}
