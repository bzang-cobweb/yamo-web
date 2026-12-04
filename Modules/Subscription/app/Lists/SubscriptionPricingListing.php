<?php

namespace Modules\Subscription\Lists;

use Bza\Form\Support\Listing;
use Bza\Form\Support\ListItem;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Location\Support\CurrentCountry;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Support\SubscribableTypes;

/**
 * « Tarifs » (décision 2026-12-04-page-tarifs) : les abonnements proposés dans le pays courant pour un type, une liste
 * par type (`OfferPricingListing`, `PartnerPricingListing`), réunies par une barre d'onglets en bas (« Offres »,
 * « Partenaires ») ; en tête, la période gratuite de chaque nouveau, puis une carte par abonnement : sa durée, son prix.
 * Pour lire, sans rien choisir ; ouverte à tous, visiteur compris.
 */
abstract class SubscriptionPricingListing extends Listing
{
    /** Les icônes des onglets, par type ; un autre type : une étiquette. */
    private const ICONS = [
        'offer' => ['ios' => 'building.2', 'android' => 'apartment'],
        'partner' => ['ios' => 'person.3', 'android' => 'groups'],
    ];

    /** Le type de ses abonnements (`offer`, `partner`). */
    abstract public static function type(): string;

    public static function name(): string
    {
        return 'subscription.pricing.'.static::type();
    }

    /** La liste du premier type déclaré, ouverte depuis « Mon espace ». */
    public static function first(): string
    {
        $types = app(SubscribableTypes::class)->keys();

        return 'subscription.pricing.'.($types[0] ?? 'offer');
    }

    public function title(): string
    {
        return __('subscription::subscription.pricing.title');
    }

    /** Les prix sont publics. */
    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return true;
    }

    public function perPage(): int
    {
        return 50;
    }

    public function searchPlaceholder(): ?string
    {
        return null;
    }

    public function emptyText(): ?string
    {
        return __('subscription::subscription.pricing.empty');
    }

    /**
     * La barre du bas : un onglet par type déclaré, chacun sa liste.
     *
     * @return list<array{key: string, label: string, icon: array{ios: string, android: string}, list: string, filter: array<string, string>}>
     */
    public function sectionTabsFor(array $filters): array
    {
        return array_map(fn (string $type): array => [
            'key' => $type,
            'label' => (string) __('subscription::subscription.pricing.types.'.$type),
            'icon' => self::ICONS[$type] ?? ['ios' => 'tag', 'android' => 'sell'],
            'list' => 'subscription.pricing.'.$type,
            'filter' => [],
        ], app(SubscribableTypes::class)->keys());
    }

    /**
     * @return Builder<Subscription>
     */
    public function query(): Builder
    {
        return Subscription::query()
            ->where('type', static::type())
            ->where('country_id', CurrentCountry::require()->getKey())
            ->where('active', true)
            ->with('country')
            ->orderBy('months');
    }

    /** En tête : « 90 jours gratuits à la publication, puis un abonnement pour rester en ligne. » */
    public function headingFor(array $filters, ?string $search = null): ?array
    {
        $type = static::type();
        $days = app(SubscribableTypes::class)->displayDays($type);

        return [
            'title' => (string) __('subscription::subscription.pricing.types.'.$type),
            'subtitle' => $days === null ? null : (string) trans_choice('subscription::subscription.pricing.free', $days, ['count' => $days]),
        ];
    }

    public function item(Model $record): ListItem
    {
        /** @var Subscription $record */
        $locale = app()->getLocale();

        return ListItem::make($record->getKey(), $record->durationLabel($locale), null)
            ->highlight($record->priceLabel($locale));
    }
}
