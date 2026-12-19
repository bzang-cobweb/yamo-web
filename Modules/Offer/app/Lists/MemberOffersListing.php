<?php

namespace Modules\Offer\Lists;

use Bza\Form\Support\Field;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Models\User;
use Modules\Auth\Support\PrivacySettings;
use Modules\Offer\Models\Offer;

/**
 * Les biens d'un membre (décision 2026-12-07-afficher-mes-biens) : ses offres visibles des autres, les plus récentes
 * d'abord, en cartes comme la recherche. Le membre en filtre caché (`member`). Ouverte depuis la flèche du carrousel de
 * sa page (`/members/{id}/offers`). Rien si le lecteur ne peut pas voir sa page, ou s'il a coupé « Afficher mes annonces ».
 * Ni recherche, ni filtres, ni vedettes en tête.
 */
class MemberOffersListing extends OfferBrowseListing
{
    /** Le champ caché de la liste. */
    public const MEMBER = 'member';

    /** Le nombre de biens du carrousel de sa page. */
    public const ON_PAGE = 10;

    /** Au-delà, la flèche ouvre la liste entière : plus que les deux cartes à l'écran (décision 2026-12-07-page-membre-identifie-pays). */
    public const ARROW_AFTER = 2;

    /** Le membre choisi, une fois cherché (par valeur du filtre). */
    private ?User $chosen = null;

    private ?string $chosenFor = null;

    public static function name(): string
    {
        return 'offer.member';
    }

    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return $user !== null;
    }

    public function title(): string
    {
        return __('offer::member.offers');
    }

    /** « Annonces », le nom du membre dessous (« page annonces du membre mettre titre: annonces et comme sous-titre le nom du membre », décision 2026-12-19-profil-annonces). */
    public function titleFor(array $filters): string
    {
        return $this->title();
    }

    /** Son nom affiché (décision 2026-12-07-nom-affiche-membre), sous « Annonces ». */
    public function subtitleFor(array $filters): ?string
    {
        $member = $this->chosenMember($filters);

        return $member === null ? null : (string) $member->display_name;
    }

    /** Deux petites cartes par ligne, comme « Récemment consultés » (« annonces membre faire les petites cards 2 par ligne », décision 2026-12-19-annonces-du-membre-en-panneau). */
    public function columnsFor(array $filters): int
    {
        return 2;
    }

    public function emptyText(): string
    {
        return __('offer::member.offers_empty');
    }

    public function searchPlaceholder(): ?string
    {
        return null;
    }

    /** @return list<Field> */
    public function filters(): array
    {
        return [Field::hidden(self::MEMBER)];
    }

    public function filtersFor(array $filters): array
    {
        return $this->filters();
    }

    protected function applyFilters(Builder $query, array $filters): void {}

    protected function pinned(): ?Builder
    {
        return null;
    }

    /** @return Builder<Offer> */
    public function query(): Builder
    {
        return $this->base()->orderByDesc('published_at')->orderByDesc('id');
    }

    /** Toujours : les biens du membre choisi, s'il les montre au lecteur ; sinon aucun. */
    protected function constrain(Builder $query, array $filters): void
    {
        $member = $this->chosenMember($filters);
        if ($member === null || ! self::shows($member, $this->user)) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->where('user_id', $member->getKey());
    }

    /**
     * Le carrousel de sa page : ses `ON_PAGE` biens les plus récents, en cartes comme l'accueil ; le lien de la liste
     * entière s'il en a plus de `ARROW_AFTER`. `null` sans bien à montrer.
     *
     * @return array{title: string, link: string|null, list: string, filter: array<string, string>, opens_in: string, items: list<array<string, mixed>>}|null
     */
    public function carousel(User $member): ?array
    {
        if (! self::shows($member, $this->user)) {
            return null;
        }

        $this->photoConversion = 'home';
        $offers = $this->query()->where('user_id', $member->getKey())->limit(self::ON_PAGE)->get();
        if ($offers->isEmpty()) {
            return null;
        }

        return [
            'title' => __('offer::member.offers'),
            // La flèche seulement au-delà de deux annonces, celles de l'écran (« la flèche vers cette liste s'affiche si
            // seulement plus de 2 annonces du membre ») : la liste entière dans un panneau (décision
            // 2026-12-19-annonces-du-membre-en-panneau) ; `link` reste pour une app plus ancienne.
            ...($offers->count() > self::ARROW_AFTER ? [
                'link' => '/members/'.$member->getKey().'/offers',
                'list' => self::name(),
                'filter' => [self::MEMBER => (string) $member->getKey()],
                'opens_in' => 'sheet',
            ] : ['link' => null]),
            'items' => $offers->map(fn (Offer $offer): array => $this->item($offer)->toArray())->values()->all(),
        ];
    }

    /** Il les montre : « Afficher mes annonces », et le lecteur peut voir sa page (décision 2026-12-07-visibilite-du-profil). */
    private static function shows(User $member, ?Authenticatable $viewer): bool
    {
        if (! $member->privacySettings()[PrivacySettings::SHOW_OFFERS]) {
            return false;
        }

        return $viewer instanceof User && Gate::forUser($viewer)->allows('viewMember', $member);
    }

    /** @param  array<string, mixed>  $filters */
    private function chosenMember(array $filters): ?User
    {
        $value = $filters[self::MEMBER] ?? null;
        if (! is_scalar($value) || ! ctype_digit((string) $value)) {
            return null;
        }
        if ($this->chosenFor !== (string) $value) {
            $this->chosenFor = (string) $value;
            $this->chosen = User::query()->find((int) $value);
        }

        return $this->chosen;
    }
}
