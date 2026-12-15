<?php

namespace Modules\Subscription\Lists;

use Bza\Form\Support\Listing;
use Bza\Form\Support\ListItem;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Auth\Models\User;
use Modules\Location\Models\Country;
use Modules\Location\Support\CurrentCountry;
use Modules\Subscription\Forms\PackBuyForm;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Services\SubscriptionService;
use Modules\Subscription\Support\SubscribableTypes;

/**
 * « Tarifs » (décision 2026-12-04-page-tarifs) : les abonnements proposés dans le pays courant pour un type, une liste
 * par type (`OfferPricingListing`, `PartnerPricingListing`), sans barre d'onglets (décision 2026-12-14-tarifs-un-seul-type) ; en tête, la période gratuite de chaque nouveau, puis une carte par abonnement : sa durée, son prix.
 * Pour lire, sans rien choisir ; ouverte à tous, visiteur compris.
 */
abstract class SubscriptionPricingListing extends Listing
{
    /** Le type de ses abonnements (`offer`, `partner`). */
    abstract public static function type(): string;

    public static function name(): string
    {
        return 'subscription.pricing.'.static::type();
    }

    /**
     * La deuxième ligne du lien « Tarifs » : avec une formule gratuite, « Essai gratuit pendant 3 mois » (la plus longue,
     * celle prise d'office) ; sinon « À partir de 7 500 FCFA par mois », le plus bas prix par mois ; aucune formule :
     * `null` (décision 2026-12-14-tarifs-ligne-a-partir-de).
     */
    public static function summary(?Country $country, string $locale): ?string
    {
        if ($country === null) {
            return null;
        }
        $plans = Subscription::query()->offeredFor(static::type(), (int) $country->getKey())->get(['months', 'max_items', 'price']);
        $free = $plans->where('price', 0)->max('months');
        if ($free !== null) {
            return trans_choice('subscription::subscription.pricing.trial', (int) $free, ['count' => $free], $locale);
        }
        // Le plus bas prix par mois : le prix d'une formule divisé par sa durée, arrondi (90 000 pour 12 mois : 7 500 par
        // mois) ; un calcul voulu par l'humain, même si aucune formule n'affiche ce prix (décision
        // 2026-12-14-tarifs-ligne-a-partir-de).
        $monthly = $plans->where('months', '>', 0)->map(fn (Subscription $plan): int => $plan->monthlyPrice())->min();

        return $monthly === null ? null : (string) __('subscription::subscription.pricing.from', ['price' => UserSubscription::formatAmount($monthly, $country->currency, $locale)], $locale);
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
     * Plus de barre du bas : chaque page « Tarifs » ne montre que son type, celle des partenaires dans « Espace
     * partenaire », celle des offres dans le menu ⋮ de « Mes offres » (décision 2026-12-14-tarifs-un-seul-type).
     */
    public function sectionTabsFor(array $filters): array
    {
        return [];
    }

    /**
     * @return Builder<Subscription>
     */
    public function query(): Builder
    {
        return Subscription::query()
            ->offeredFor(static::type(), (int) CurrentCountry::require()->getKey())
            ->with('country');
    }

    /**
     * En tête : « Un abonnement validé pour être affiché. » ; plus de période gratuite à la publication (décision
     * 2026-12-05-sans-abonnement-gratuit).
     */
    public function headingFor(array $filters, ?string $search = null): ?array
    {
        return [
            'title' => (string) __('subscription::subscription.pricing.types.'.static::type()),
            'subtitle' => (string) __('subscription::subscription.pricing.intro'),
        ];
    }

    public function item(Model $record): ListItem
    {
        /** @var Subscription $record */
        $locale = app()->getLocale();

        // La durée en titre ; dessous, en gris, son prix ; au-delà d'un mois, sur sa propre ligne, « 7 500 FCFA par mois »,
        // pour ne pas mélanger les deux prix (décision 2026-12-14-tarifs-prix-mensuel). Un pack d'offres dure un mois : le
        // nombre d'offres en titre, « 20 000 FCFA par mois » dessous, puis « Soit 4 000 FCFA par offre » (décision
        // 2026-12-14-packs-mensuels). À droite, en vert, ce qu'elle fait gagner par cible et par mois sur la plus chère :
        // « −25 % ».
        $item = app(SubscribableTypes::class)->isPacked($record->type)
            ? ListItem::make($record->getKey(), $record->itemsLabel($locale), $record->perMonthLabel($locale))->detail($record->perItemLabel($locale))
            : ListItem::make($record->getKey(), $record->durationLabel($locale), (int) $record->price === 0 ? (string) __('subscription::subscription.pricing.trial_short', [], $locale) : $record->priceLabel($locale))->detail($record->monthlyLabel($locale));
        $highest = $this->highestUnitPrice($record);
        $saving = $highest > 0 && (int) $record->price > 0 ? (int) round(100 * (1 - $record->unitPrice() / $highest)) : 0;

        // Gratuite : mise en avant, en vert, pour se voir (décision 2026-12-14-carte-mise-en-avant).
        if ((int) $record->price === 0) {
            $item->emphasis('success');
        }
        // Un pack s'achète ici, s'il est proposé au compte : « Prendre ce pack » dans un panneau à la hauteur de son contenu
        // (contrat 2026-12-14-acheter-un-pack).
        if ($this->canBuy($record)) {
            $item->tap((string) __('subscription::subscription.pack.buy_one', [], $locale), form: PackBuyForm::name(), record: $record->getKey(), opensIn: 'sheet');
        }

        return $saving > 0 ? $item->tag((string) __('subscription::subscription.pricing.saving', ['percent' => $saving], $locale), 'success')->tagRight() : $item;
    }

    /** @var list<int>|null les formules que le compte peut acheter */
    private ?array $buyable = null;

    /** Le compte peut-il acheter un pack de cette formule ? Un type en packs, proposée à son compte. */
    private function canBuy(Subscription $plan): bool
    {
        if (! $this->user instanceof User || ! app(SubscribableTypes::class)->isPacked($plan->type)) {
            return false;
        }
        $this->buyable ??= app(SubscriptionService::class)->plansForHolder((int) $this->user->getKey(), (string) $plan->type, (int) $plan->country_id)->modelKeys();

        return in_array((int) $plan->getKey(), array_map('intval', $this->buyable), true);
    }

    /** @var array<string, int> le plus haut prix par cible et par mois, par pays */
    private array $highest = [];

    /** Le plus haut prix par cible et par mois des formules proposées du même type et du même pays. */
    private function highestUnitPrice(Subscription $plan): int
    {
        return $this->highest[(string) $plan->country_id] ??= (int) Subscription::query()->offeredFor(static::type(), (int) $plan->country_id)->where('price', '>', 0)
            ->get(['months', 'max_items', 'price'])->map(fn (Subscription $other): int => $other->unitPrice())->max();
    }
}
