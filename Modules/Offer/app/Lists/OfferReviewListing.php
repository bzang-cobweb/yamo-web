<?php

namespace Modules\Offer\Lists;

use Bza\Form\Support\Field;
use Bza\Form\Support\Listing;
use Bza\Form\Support\ListItem;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Models\User;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Lists\Concerns\PresentsReviews;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferReview;
use Modules\Offer\Services\MemberProfile;

/**
 * Tous les avis d'une offre, en liste comme « Mes logements », avec la recherche (décision
 * 2026-11-25-liste-avis-generique) : ouverte par « Voir tous les 3 avis » de la fiche, l'offre en champ caché.
 * - En titre, « Avis » ; sous la recherche, la note et le nombre d'avis, « 4,7 (3) ».
 * - Un avis comme sur la page d'un membre : la personne et la date, les étoiles, le commentaire en citation (décision
 *   2026-12-29-avis-d-une-annonce-comme-le-profil).
 * - La recherche porte sur le commentaire et le nom d'utilisateur, jamais le prénom.
 * - Publique, comme la fiche : seulement les avis d'une offre que le compte (ou le visiteur) peut voir.
 */
class OfferReviewListing extends Listing
{
    use PresentsReviews;

    /** Le champ caché de l'offre. */
    public const OFFER = 'offer';

    public static function name(): string
    {
        return 'offer.reviews';
    }

    public static function isAvailable(): bool
    {
        return app(DomainRegistry::class)->active() !== null;
    }

    /** Comme la fiche et ses avis : un visiteur aussi. */
    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return true;
    }

    public function title(): string
    {
        return __('offer::offer.section_titles.reviews');
    }

    /**
     * En tête de la liste, la note de l'annonce et son nombre d'avis, « 3,5 (2) », comme sur la page d'un membre (décision
     * 2026-12-29-avis-d-une-annonce-comme-le-profil). Une recherche ne les change pas.
     *
     * @return array{title: string|null, subtitle: string|null}
     */
    public function headingFor(array $filters, ?string $search = null): array
    {
        $offer = $this->chosenOffer($filters);
        $average = $offer?->reviews_avg_rating;

        return ['title' => $average === null ? null : MemberProfile::rating((float) $average, (int) $offer->reviews_count, $this->locale()), 'subtitle' => null];
    }

    /** @return list<Field> */
    public function filters(): array
    {
        return [Field::hidden(self::OFFER)];
    }

    /** Toujours : les avis de l'offre choisie ; sans offre visible, aucun. */
    protected function constrain(Builder $query, array $filters): void
    {
        $offer = $this->chosenOffer($filters);
        // Sans offre visible, aucun avis.
        if ($offer === null) {
            $query->whereRaw('1 = 0');

            return;
        }
        $query->whereIn('booking_id', Booking::query()->select('id')->where('offer_id', $offer->getKey()));
    }

    public function searchPlaceholder(): string
    {
        // « Rechercher… », le même partout (décision 2026-11-22-recherche-placeholder-unique).
        return __('form::mobile.form.search');
    }

    protected function search(Builder $query, string $term): void
    {
        $this->orWhereContains($query, ['comment'], $term);
        // Le nom d'utilisateur, celui qui s'affiche ; jamais le prénom, que la recherche laisserait deviner (décision
        // 2026-12-29-recherche-des-avis-sans-prenom).
        $query->orWhereHas('user', fn (Builder $user) => $user->where(fn (Builder $columns) => $this->orWhereContains($columns, ['name'], $term)));
    }

    public function emptyText(): string
    {
        return __('offer::mobile.offer.noReviews');
    }

    /**
     * Du plus récent au plus ancien, comme sur la fiche.
     *
     * @return Builder<OfferReview>
     */
    public function query(): Builder
    {
        return OfferReview::query()->revealed()->with([...$this->reviewAuthor(), ...$this->reviewReply()])->orderByDesc('updated_at')->orderByDesc('id');
    }

    public function item(Model $record): ListItem
    {
        /** @var OfferReview $record */
        // Jamais sa ville ni son pays (« on affiche jamais la ville et le pays dans les avis », décision 2026-12-19-lieu-sur-le-profil).
        return $this->signedReview($record);
    }

    /**
     * L'offre des filtres, si le compte (ou le visiteur) peut la voir et qu'elle montre ses avis.
     *
     * @param  array<string, mixed>  $filters
     */
    private function chosenOffer(array $filters): ?Offer
    {
        if (! isset($filters[self::OFFER]) || ! is_scalar($filters[self::OFFER])) {
            return null;
        }
        $offer = Offer::query()->find((string) $filters[self::OFFER]);
        if ($offer === null || ! $offer->showsReviews()) {
            return null;
        }

        return Gate::forUser($this->user)->allows('show', $offer) ? $offer : null;
    }

    private function locale(): string
    {
        return $this->user instanceof User ? $this->user->preferredLocale() : app()->getLocale();
    }
}
