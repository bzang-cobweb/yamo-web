<?php

namespace Modules\Offer\Lists\Concerns;

use Modules\Auth\Models\User;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Lists\MyGivenReviewsListing;
use Modules\Offer\Lists\MyReceivedRatingsListing;
use Modules\Offer\Lists\MyReviewsToGiveListing;
use Modules\Offer\Support\ReviewsToGive;

/**
 * « Mes avis » (contrat 2026-12-10-mes-avis) : trois listes reliées par la barre d'onglets du bas, « À donner »,
 * « Donnés », « Reçus » ; le même titre ; un point sur « À donner » tant qu'il y en a.
 */
trait TabsMyReviews
{
    public static function isAvailable(): bool
    {
        return app(DomainRegistry::class)->active() !== null;
    }

    public function title(): string
    {
        return __('offer::review.mine.title');
    }

    public function searchPlaceholder(): string
    {
        // « Rechercher… », le même partout (décision 2026-11-22-recherche-placeholder-unique).
        return __('form::mobile.form.search');
    }

    /** @return list<array{key: string, label: string, icon: array{ios: string, android: string}, list: string, filter: array<string, string>, dot?: bool}> */
    public function sectionTabsFor(array $filters): array
    {
        $toGive = $this->user instanceof User ? app(ReviewsToGive::class)->asMember($this->user) !== [] : false;

        return [
            ['key' => 'to_give', 'label' => (string) __('offer::review.mine.to_give'), 'icon' => ['ios' => 'star', 'android' => 'star'], 'list' => MyReviewsToGiveListing::name(), 'filter' => [], 'dot' => $toGive],
            ['key' => 'given', 'label' => (string) __('offer::review.mine.given'), 'icon' => ['ios' => 'square.and.pencil', 'android' => 'rate_review'], 'list' => MyGivenReviewsListing::name(), 'filter' => []],
            ['key' => 'received', 'label' => (string) __('offer::review.mine.received'), 'icon' => ['ios' => 'tray.and.arrow.down', 'android' => 'inbox'], 'list' => MyReceivedRatingsListing::name(), 'filter' => []],
        ];
    }

    private function locale(): string
    {
        return $this->user instanceof User ? $this->user->preferredLocale() : app()->getLocale();
    }
}
