<?php

namespace Modules\Offer\Lists\Concerns;

use Bza\Form\Support\Field;
use Modules\Auth\Models\User;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Lists\MyGivenReviewsListing;
use Modules\Offer\Lists\MyReceivedRatingsListing;
use Modules\Offer\Lists\MyReviewsToGiveListing;
use Modules\Offer\Support\ReviewsToGive;

/**
 * « Mes avis » (contrat 2026-12-10-mes-avis) : trois listes reliées par la barre d'onglets du bas, « À donner »,
 * « Donnés », « Reçus » ; un point sur « À donner » tant qu'il y en a. Selon le rôle, un filtre caché `role`
 * (décision 2026-12-10-avis-par-role) : `client` (« Mes avis », groupe « Client ») ou `advertiser` (« Avis clients »,
 * groupe « Annonceur »).
 */
trait TabsMyReviews
{
    public const ROLE = 'role';

    public const CLIENT = 'client';

    public const ADVERTISER = 'advertiser';

    public static function isAvailable(): bool
    {
        return app(DomainRegistry::class)->active() !== null;
    }

    public function title(): string
    {
        return __('offer::review.mine.title');
    }

    public function titleFor(array $filters): string
    {
        return self::advertiser($filters) ? (string) __('offer::review.mine.advertiser_title') : $this->title();
    }

    public function searchPlaceholder(): string
    {
        // « Rechercher… », le même partout (décision 2026-11-22-recherche-placeholder-unique).
        return __('form::mobile.form.search');
    }

    /** @return list<Field> */
    public function filters(): array
    {
        return [Field::hidden(self::ROLE)];
    }

    public function filtersFor(array $filters): array
    {
        return $this->filters();
    }

    /** @param  array<array-key, mixed>  $filters */
    protected static function advertiser(array $filters): bool
    {
        return ($filters[self::ROLE] ?? null) === self::ADVERTISER;
    }

    /**
     * Ses avis à donner dans ce rôle.
     *
     * @param  array<array-key, mixed>  $filters
     * @return list<int>
     */
    protected function toGive(array $filters): array
    {
        if (! $this->user instanceof User) {
            return [];
        }
        $reviews = app(ReviewsToGive::class);

        return self::advertiser($filters) ? $reviews->asOwner($this->user) : $reviews->asMember($this->user);
    }

    /** Les onglets en haut, avec leur libellé (décision 2026-12-10-avis-onglets-en-haut). */
    public function sectionTabsOnTop(): bool
    {
        return true;
    }

    /** @return list<array{key: string, label: string, icon: array{ios: string, android: string}, list: string, filter: array<string, string>, dot?: bool}> */
    public function sectionTabsFor(array $filters): array
    {
        $filter = [self::ROLE => self::advertiser($filters) ? self::ADVERTISER : self::CLIENT];

        return [
            ['key' => 'to_give', 'label' => (string) __('offer::review.mine.to_give'), 'icon' => ['ios' => 'star', 'android' => 'star'], 'list' => MyReviewsToGiveListing::name(), 'filter' => $filter, 'dot' => $this->toGive($filters) !== []],
            ['key' => 'given', 'label' => (string) __('offer::review.mine.given'), 'icon' => ['ios' => 'square.and.pencil', 'android' => 'rate_review'], 'list' => MyGivenReviewsListing::name(), 'filter' => $filter],
            ['key' => 'received', 'label' => (string) __('offer::review.mine.received'), 'icon' => ['ios' => 'tray.and.arrow.down', 'android' => 'inbox'], 'list' => MyReceivedRatingsListing::name(), 'filter' => $filter],
        ];
    }

    private function locale(): string
    {
        return $this->user instanceof User ? $this->user->preferredLocale() : app()->getLocale();
    }
}
