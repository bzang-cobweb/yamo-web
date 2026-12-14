<?php

namespace Modules\Subscription\Lists;

use App\Models\Setting;
use Bza\Form\Support\DisplayTime;
use Bza\Form\Support\Field;
use Bza\Form\Support\Listing;
use Bza\Form\Support\ListItem;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Models\User;
use Modules\Subscription\Contracts\Subscribable;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Forms\SubscriptionExtendForm;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Support\ExtendAction;
use Modules\Subscription\Support\SubscribableTypes;

/**
 * La page de l'abonnement d'une offre ou d'un partenaire (décision 2026-12-04-page-abonnement), ouverte à tout moment par
 * « Abonnement » dans le menu de sa carte (« Mes offres », « Mes partenaires ») ; l'offre ou le partenaire en champ
 * caché (`target`, « offer.3 »).
 * - En tête, son nom, l'adresse d'une offre en sous-titre (décision 2026-12-04-page-abonnement-adresse) et, en note, la
 *   pastille de sa carte (« Publiée jusqu'au 4 déc. 2026 », « En ligne, expire dans 4 jours », décisions
 *   2026-12-04-note-en-tete-liste et 2026-12-04-page-abonnement-note-statut).
 * - Une carte par abonnement pris, du plus récent au plus ancien : sa durée, son montant, son statut en pastille, sa
 *   référence et sa date ; en attente, les instructions de paiement du pays ; validé, la période obtenue ; refusé, le motif.
 * - En bas, « Prolonger » quand les conditions sont réunies (décision 2026-12-04-page-abonnement-prolonger).
 * - Toucher un abonnement ouvre le fil de l'offre ou du partenaire (décision 2026-12-04-page-abonnement-vers-le-fil).
 * - Pour ceux qui le gèrent seulement (`subscriptionOwners()` : l'auteur d'une offre, les administrateurs d'un
 *   partenaire) ; un autre compte : aucune carte.
 */
class SubscriptionHistoryListing extends Listing
{
    /** Le champ caché de ce qui s'abonne : « offer.3 », « partner.5 ». */
    public const TARGET = 'target';

    public static function name(): string
    {
        return 'subscription.history';
    }

    /** Le filtre d'une carte : la page de son abonnement. */
    public static function filterFor(Subscribable&Model $target): ?array
    {
        $type = app(SubscribableTypes::class)->typeOf($target);

        return $type === null ? null : [self::TARGET => $type.'.'.$target->getKey()];
    }

    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return $user instanceof User;
    }

    public function title(): string
    {
        return __('subscription::subscription.history.title');
    }

    public function searchPlaceholder(): ?string
    {
        return null;
    }

    public function emptyText(): string
    {
        return __('subscription::subscription.history.empty');
    }

    /** @return list<Field> */
    public function filters(): array
    {
        return [Field::hidden(self::TARGET)];
    }

    /** Son titre est le nom de l'offre ou du partenaire, pas un compte : gardé même vide (décision 2026-12-11-liste-vide-sans-doublon). */
    public function hidesHeadingWhenEmpty(): bool
    {
        return false;
    }

    /** En tête : son nom ; en note, la pastille de sa carte (décision 2026-12-04-page-abonnement-note-statut). */
    public function headingFor(array $filters, ?string $search = null): ?array
    {
        $target = $this->chosenTarget($filters);
        if ($target === null) {
            return null;
        }
        $locale = $this->locale();

        return [
            'title' => $target->subscriptionTitle($locale),
            'subtitle' => $target->subscriptionLocation($locale),
            'note' => $target->subscriptionStatusLabel($locale),
        ];
    }

    /**
     * Le bouton du bas : « Prolonger », quand les conditions sont réunies (les mêmes que sur sa carte, décision
     * 2026-12-04-page-abonnement-prolonger) ; il ouvre l'écran des abonnements proposés.
     *
     * @return array{label: string, form: string|null, link: string|null, record?: string}|null
     */
    public function footerFor(array $filters): ?array
    {
        $target = $this->chosenTarget($filters);
        $record = $target === null ? null : ExtendAction::record($target, Gate::forUser($this->user)->allows('extend', $target));

        return $record === null ? null : [
            'label' => (string) __('subscription::subscription.extend'),
            'form' => SubscriptionExtendForm::name(),
            'link' => null,
            'record' => $record,
        ];
    }

    /**
     * @return Builder<UserSubscription>
     */
    public function query(): Builder
    {
        return UserSubscription::query()->orderByDesc('created_at')->orderByDesc('id');
    }

    /** Toujours : les abonnements de la cible choisie, s'il la gère ; sinon aucun. */
    protected function constrain(Builder $query, array $filters): void
    {
        $target = $this->chosenTarget($filters);
        if ($target === null) {
            $query->whereRaw('1 = 0');

            return;
        }
        // Dans un pack : aussi ceux de son pack, pris depuis une autre offre (contrat 2026-12-14-abonnements-packs).
        $pack = $target->getAttribute('subscription_pack_id');
        $query->where(fn (Builder $query) => $query->where(fn (Builder $own) => $own->where('subscribable_type', $target->getMorphClass())->where('subscribable_id', $target->getKey()))
            ->when($pack !== null, fn (Builder $query) => $query->orWhere('subscription_pack_id', $pack)));
    }

    public function item(Model $record): ListItem
    {
        /** @var UserSubscription $record */
        $locale = $this->locale();
        $status = $record->status;
        $duration = (string) trans_choice('subscription::subscription.months', $record->months, ['count' => $record->months], $locale);
        $amount = $record->amount > 0 ? $record->formattedAmount($locale) : (string) __('subscription::subscription.free', [], $locale);

        $item = ListItem::make($record->getKey(), $duration, $this->note($record, $locale))
            ->tag($status->label(), $status->tone())
            ->highlight($amount)
            ->detail((string) __('subscription::subscription.history.detail', [
                'reference' => $record->reference,
                'date' => DisplayTime::date($record->created_at, 'll', $locale),
            ], $locale));
        // Toucher un abonnement ouvre le fil de l'offre ou du partenaire : ses étapes et les messages avec l'équipe
        // (décision 2026-12-04-page-abonnement-vers-le-fil).
        $page = $this->threadPage($record);

        return $page === null ? $item : $item->link($page);
    }

    /** La page de la dernière notification de ce fil que le compte voit, ou `null`. */
    private function threadPage(UserSubscription $record): ?string
    {
        $target = $record->target();

        return $this->user instanceof User && $target instanceof Model ? ExtendAction::threadPage($target, $this->user) : null;
    }

    /** En attente : les instructions de paiement ; validé : la période obtenue ; refusé : le motif. */
    private function note(UserSubscription $record, string $locale): ?string
    {
        return match ($record->status) {
            SubscriptionStatusEnum::PENDING => $this->instructions($record, $locale),
            SubscriptionStatusEnum::VALIDATED => $record->starts_at === null || $record->expires_at === null ? null : (string) __('subscription::subscription.history.period', [
                'from' => DisplayTime::date($record->starts_at, 'll', $locale),
                'to' => DisplayTime::date($record->expires_at, 'll', $locale),
            ], $locale),
            SubscriptionStatusEnum::REFUSED => trim((string) $record->refusal_reason) === '' ? null : (string) $record->refusal_reason,
        };
    }

    private function instructions(UserSubscription $record, string $locale): string
    {
        $target = $record->target();
        $countryId = $target instanceof Model && $target->getAttribute('country_id') !== null ? (int) $target->getAttribute('country_id') : null;

        return trim((string) __('subscription::subscription.history.pending', ['reference' => $record->reference], $locale)."\n\n".Setting::paymentInstructions($locale, $countryId));
    }

    /**
     * L'offre ou le partenaire des filtres, si le compte le gère.
     *
     * @param  array<string, mixed>  $filters
     */
    private function chosenTarget(array $filters): (Subscribable&Model)|null
    {
        $value = $filters[self::TARGET] ?? null;
        if (! is_string($value) || ! str_contains($value, '.') || ! $this->user instanceof User) {
            return null;
        }
        [$type, $id] = explode('.', $value, 2);
        $target = app(SubscribableTypes::class)->find($type, $id);
        if ($target === null) {
            return null;
        }

        return $target->subscriptionOwners()->contains(fn (User $owner): bool => (int) $owner->getKey() === (int) $this->user->getKey()) ? $target : null;
    }

    private function locale(): string
    {
        return $this->user instanceof User ? $this->user->preferredLocale() : app()->getLocale();
    }
}
