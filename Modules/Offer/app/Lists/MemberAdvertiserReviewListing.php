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
use Modules\Notification\Support\ActorData;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferReview;
use Modules\Offer\Services\MemberProfile;

/**
 * Les avis des clients sur les annonces d'un membre : ouverte par le lien de sa « Note comme annonceur », sur sa page de
 * profil (« plutôt mettre un lien sur la note de chaque type », décision 2026-12-19-profil-notes-vers-les-avis).
 * Sa note en tête du contenu (« 4,8 (2) »), sans recherche (« pas de recherche dans ces 2 listes et ne pas afficher la note »), une carte par avis (le client, les
 * étoiles, l'annonce et la date, le commentaire). Seulement les avis déjà lisibles, et seulement si sa page est visible
 * de ce compte.
 */
class MemberAdvertiserReviewListing extends Listing
{
    /** Le champ caché du membre. */
    public const MEMBER = 'member';

    public static function name(): string
    {
        return 'offer.member.advertiser_reviews';
    }

    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return $user instanceof User;
    }

    public function title(): string
    {
        return (string) __('offer::member.host_rating');
    }

    /** Son nom sous le titre. */
    public function subtitleFor(array $filters): ?string
    {
        return $this->chosenMember($filters)?->display_name;
    }

    /**
     * En tête du contenu, sa note : « 4,8 (2) ».
     *
     * @return array{title: string|null, subtitle: string|null}
     */
    public function headingFor(array $filters, ?string $search = null): array
    {
        $member = $this->chosenMember($filters);
        $average = $member === null ? null : OfferReview::query()->revealed()->whereIn('booking_id', $this->bookingsOf($member))->avg('rating');
        $count = $this->countFor($search, $filters);

        return [
            // Sa note en titre du contenu, « 4,8 (2) », comme sur sa page (« mettre un titre dans le contenu qui est la note »).
            'title' => $average === null || $count === 0 ? null : MemberProfile::rating((float) $average, $count, $this->locale()),
            'subtitle' => null,
        ];
    }

    /** @return list<Field> */
    public function filters(): array
    {
        return [Field::hidden(self::MEMBER)];
    }

    /** Toujours : les avis sur les annonces du membre choisi ; sans membre visible, aucun. */
    protected function constrain(Builder $query, array $filters): void
    {
        $member = $this->chosenMember($filters);
        if ($member === null) {
            $query->whereRaw('1 = 0');

            return;
        }
        $query->whereIn('booking_id', $this->bookingsOf($member));
    }

    /** Sans recherche (« pas de recherche dans ces 2 listes »). */
    public function searchPlaceholder(): ?string
    {
        return null;
    }

    public function emptyText(): string
    {
        return __('offer::mobile.offer.noReviews');
    }

    /** @return Builder<OfferReview> */
    public function query(): Builder
    {
        return OfferReview::query()->revealed()->with(['user', 'booking.offer'])->orderByDesc('updated_at')->orderByDesc('id');
    }

    public function item(Model $record): ListItem
    {
        /** @var OfferReview $record */
        // La personne comme sur « Avis sur vous » (« cards avis ajouter personne », décision 2026-12-19-profil-notes-vers-les-avis) :
        // sa photo (selon sa confidentialité), sinon l'icône d'utilisateur, son nom et la date ; l'annonce notée sur sa
        // ligne ; le commentaire en citation, les étoiles.
        $actor = $record->user instanceof User ? ActorData::forNotification($record->user, $this->user instanceof User ? $this->user : null, initials: false) : null;
        $offer = trim((string) $record->booking?->offer?->getTranslation('title', $this->locale()));

        return ListItem::make($record->getKey(), (string) ($actor['name'] ?? $record->user?->display_name ?? ''))
            ->avatar($actor['photo'] ?? null, '', inline: true)
            ->date($record->created_at?->toIso8601String())
            ->highlight($offer === '' ? null : $offer)
            ->quote($record->comment, 1000)
            ->rating($record->rating, 1)
            // Sans cadre, un trait entre les avis, comme avant (« garder un affichage comme avant sans bordures »).
            ->reviewLayout();
    }

    /** Les séjours sur les annonces de `$member`. */
    private function bookingsOf(User $member): Builder
    {
        return Booking::query()->select('id')->whereIn('offer_id', Offer::query()->select('id')->where('user_id', $member->getKey()));
    }

    /**
     * Le membre des filtres, si sa page est visible de ce compte (décision 2026-12-07-visibilite-du-profil).
     *
     * @param  array<string, mixed>  $filters
     */
    private function chosenMember(array $filters): ?User
    {
        if (! isset($filters[self::MEMBER]) || ! is_scalar($filters[self::MEMBER]) || ! $this->user instanceof User) {
            return null;
        }
        $member = User::query()->find((string) $filters[self::MEMBER]);

        return $member !== null && Gate::forUser($this->user)->allows('viewMember', $member) ? $member : null;
    }

    private function locale(): string
    {
        return $this->user instanceof User ? $this->user->preferredLocale() : app()->getLocale();
    }
}
