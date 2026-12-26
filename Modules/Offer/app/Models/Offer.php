<?php

namespace Modules\Offer\Models;

use App\Models\Concerns\HasCountry;
use App\Models\Concerns\HasDisplayPeriod;
use App\Models\Setting;
use App\Support\MediaUrl;
use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\AppScreen;
use Bza\Form\Support\Locales;
use Bza\Form\Support\Submission;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Number;
use Modules\Auth\Models\MemberBlock;
use Modules\Auth\Models\MemberMeasure;
use Modules\Auth\Models\User;
use Modules\Conversation\Concerns\HasConversation;
use Modules\Conversation\Contracts\Conversable;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Models\ConversationMessage;
use Modules\Location\Models\Address;
use Modules\Offer\Database\Factories\OfferFactory;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Enums\OfferStatusEnum;
use Modules\Offer\Enums\WishlistKindEnum;
use Modules\Offer\Lists\OfferCardTitle;
use Modules\Offer\Lists\OfferListing;
use Modules\Offer\Lists\WishlistPickerListing;
use Modules\Offer\Services\BookingService;
use Modules\Offer\Services\OfferPhotoService;
use Modules\Offer\Support\OfferRank;
use Modules\Subscription\Concerns\DisplaysPackPeriod;
use Modules\Subscription\Concerns\HasSubscriptionPack;
use Modules\Subscription\Concerns\HasSubscriptions;
use Modules\Subscription\Contracts\Packable;
use Modules\Subscription\Models\SubscriptionPack;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Sluggable\HasTranslatableSlug;
use Spatie\Sluggable\SlugOptions;
use Spatie\Translatable\HasTranslations;

/**
 * Une offre (décision 2026-11-18-offres-et-domaines) : ce qu'un compte propose,
 * quel que soit le domaine du projet. Les champs communs sont des colonnes ; les
 * attributs propres au domaine (`Domain::attributes()`) sont dans `details` ; un
 * attribut traduisible y est rangé par langue (`{"note": {"fr": …, "en": …}}`).
 *
 * @property int $user_id
 * @property string|null $locale langue d'origine (décision 2026-11-19-contrat-langue-saisie-allemand)
 * @property int|null $category_id
 * @property string $title
 * @property string|null $description
 * @property OfferStatusEnum $status
 * @property string|null $price
 * @property-read string|null $currency la devise de son pays (décision 2026-11-25-devise-du-pays)
 * @property array<string, mixed>|null $details
 * @property bool $show_address afficher l'adresse sur la fiche (décision 2026-11-21-afficher-adresse)
 * @property string|null $phone téléphone de contact, E.164 (décision 2026-11-21-contact-offre)
 * @property string|null $email e-mail de contact (décision 2026-11-21-contact-offre)
 * @property Carbon|null $published_at
 * @property int|null $featured_pack_id son pack « À la une », la mise en avant tant qu'il court (contrat
 *                                      2026-12-18-mise-en-avant-par-packs)
 * @property int|null $boosted_pack_id son pack « En vedette dans la région », de même
 * @property bool|null $is_favorite chargé par `withFavoriteOf()`
 * @property-read User $user
 * @property-read OfferCategory|null $category
 * @property-read OfferAddress|null $offerAddress l'adresse et son indication (décision 2026-11-19-contrat-adresse-offre-table)
 * @property-read Address|null $address l'adresse partagée, à travers `offerAddress`
 * @property-read Collection<int, OfferInformation> $informations
 * @property float|string|null $reviews_avg_rating moyenne des notes, enregistrée et tenue à jour par ses avis
 * @property int $reviews_count nombre d'avis, enregistré et tenu à jour par ses avis (décision
 *                              2026-11-25-accueil-a-grande-echelle)
 * @property int $rank_score son score dans l'ordre des locations meublées, en millièmes (`OfferRank`)
 */
#[Fillable(['user_id', 'country_id', 'locale', 'category_id', 'title', 'description', 'status', 'price', 'details', 'show_address', 'address_visibility', 'show_taken_dates', 'phone', 'email', 'published_at', 'starts_at', 'expires_at'])]
#[UseFactory(OfferFactory::class)]
class Offer extends Model implements Conversable, HasMedia, Packable
{
    /** L'adresse affichée par défaut, comme la colonne (décision 2026-11-21-afficher-adresse). */
    protected $attributes = ['show_address' => true, 'address_visibility' => self::ADDRESS_ACCEPTED, 'show_taken_dates' => true];

    /** @use HasFactory<OfferFactory> */
    use DisplaysPackPeriod, HasConversation, HasCountry, HasDisplayPeriod, HasFactory, HasSubscriptionPack, HasSubscriptions, HasTranslatableSlug, InteractsWithMedia, SoftDeletes;

    /** Son pack, d'où vient sa période d'affichage (décision 2026-12-17-periode-lue-sur-le-pack). */
    protected $with = ['subscriptionPack'];

    /** Ses dates, lues sur son pack, avec ses attributs (le formulaire du back-office). */
    protected $appends = ['starts_at', 'expires_at'];

    use HasTranslations { normalizeLocale as translatableLocale; }

    /**
     * Textes traduits (décision 2026-11-18-offres-multilingues-categories-arbre) :
     * lus dans la langue courante, sinon la langue par défaut, sinon une autre.
     *
     * @var list<string>
     */
    public array $translatable = ['title', 'url', 'description'];

    public const PHOTOS = 'photos';

    /** Le type de ses packs « À la une » (contrat 2026-12-18-mise-en-avant-par-packs). */
    public const FEATURED = 'offer_featured';

    /** Le type de ses packs « En vedette dans la région ». */
    public const BOOSTED = 'offer_boosted';

    /**
     * Les zones de mise en avant de l'accueil, pour leurs statistiques : le bloc « À la une », la tête du carrousel de sa
     * région (décision 2026-12-20-statistiques-zones-mises-en-avant). Aussi le `?from=` du lien de leurs cartes.
     */
    public const FEATURED_ZONE = 'featured';

    public const BOOSTED_ZONE = 'boosted';

    /** Le carrousel de sa région à l'accueil, en vedette ou non : ses vues là (décision 2026-12-20-vues-carrousel-region). */
    public const REGION_ZONE = 'region';

    /** Ses types de mise en avant. */
    public const PROMOTION_TYPES = [self::FEATURED, self::BOOSTED];

    /**
     * Le titre, saisi dans l'app comme au back-office : 50 caractères au plus (décision 2026-11-25-titre-offre-50) ;
     * la base en garde 255.
     */
    public const TITLE_MAX_LENGTH = 50;

    /** 1000 caractères au plus pour sa description (décision 2026-12-18-description-offre-1000). */
    public const DESCRIPTION_MAX_LENGTH = 1000;

    /** La règle d'annulation d'un séjour, en jours avant l'arrivée : la veille par défaut, 30 au plus (décision 2026-12-25-regle-d-annulation-en-jours). */
    public const CANCEL_DAYS_DEFAULT = 1;

    public const CANCEL_DAYS_MAX = 30;

    /**
     * Un texte manquant dans `$locale` s'affiche dans la langue d'origine de l'offre,
     * puis la langue par défaut, puis une autre (décision 2026-11-19-contrat-langue-saisie-allemand).
     */
    protected function normalizeLocale(string $key, string $locale, bool $useFallbackLocale): string
    {
        return OriginalLocale::pick($this->getTranslatedLocales($key), $locale, $useFallbackLocale ? $this->locale : null)
            ?? $this->translatableLocale($key, $locale, $useFallbackLocale);
    }

    /**
     * Le slug `url`, tiré du titre dans chaque langue (décision 2026-11-25-slug-url-offres-partenaires), unique par
     * pays et par langue (décision 2026-11-25-slug-unique-par-pays).
     */
    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()->generateSlugsFrom('title')->saveSlugsTo('url')
            ->extraScope(fn (Builder $query): Builder => $query->where('country_id', $this->country_id));
    }

    /**
     * Quand l'adresse est montrée (décision 2026-11-29-consentements) : sur la fiche, à tous ; seulement dans une
     * demande acceptée (le défaut) ; jamais. Le propriétaire la voit toujours.
     */
    public const ADDRESS_ALWAYS = 'always';

    public const ADDRESS_ACCEPTED = 'accepted';

    public const ADDRESS_NEVER = 'never';

    /** @var list<string> */
    public const ADDRESS_VISIBILITIES = [self::ADDRESS_ALWAYS, self::ADDRESS_ACCEPTED, self::ADDRESS_NEVER];

    /** L'adresse sur la fiche, à tous : seulement « toujours ». */
    public function showsAddressPublicly(): bool
    {
        return $this->address_visibility === self::ADDRESS_ALWAYS;
    }

    /**
     * Publier fixe la date de publication, une fois.
     */
    protected static function booted(): void
    {
        static::saving(function (Offer $offer): void {
            if ($offer->status === OfferStatusEnum::PUBLISHED && $offer->published_at === null) {
                $offer->published_at = now();
            }
            // Nouvelle à compter de sa première publication (contrat 2026-12-26-ordre-des-annonces-par-note).
            if (! $offer->exists || $offer->isDirty('published_at')) {
                $offer->rank_score = $offer->rankScore();
            }
            // L'adresse peut-elle être montrée dans une demande : sauf « jamais » (décision 2026-11-29-consentements).
            $offer->show_address = $offer->address_visibility !== self::ADDRESS_NEVER;
        });
        // Le réglage changé : ses réservations déjà faites le suivent aussi, celles acceptées comprises (« Oui, aligner »,
        // décision 2026-12-19-adresse-reservations-alignees) ; « après une demande acceptée » reste tranché à l'affichage.
        static::saved(function (Offer $offer): void {
            if ($offer->wasChanged('address_visibility')) {
                $offer->bookings()->update(['show_address' => $offer->show_address]);
            }
            if ($offer->wasChanged(['title', 'locale', 'details'])) {
                $offer->updateOpenBookings();
            }
        });
    }

    /**
     * Ses réservations encore ouvertes suivent ce qui vient de changer sur elle ; les autres gardent leur copie (contrat
     * 2026-12-23-supprimer-ou-archiver-une-annonce).
     */
    public function updateOpenBookings(): void
    {
        $this->bookings()->open()->eachById(fn (Booking $booking) => $booking->followOffer($this));
    }

    /**
     * @return array<string, string>
     */
    /**
     * La devise de l'offre : celle de son pays (décision 2026-11-25-devise-du-pays) ; plus de colonne à part.
     *
     * @return Attribute<string|null, never>
     */
    protected function currency(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->country?->currency);
    }

    protected function casts(): array
    {
        return [
            'status' => OfferStatusEnum::class,
            'price' => 'decimal:2',
            'details' => 'array',
            'show_address' => 'boolean',
            'show_taken_dates' => 'boolean',
            'published_at' => 'datetime',
            // « Désactivée par l'équipe » (contrat 2026-12-21-mesures-d-un-signalement).
            'deactivated_at' => 'datetime',
            'status_before_deactivation' => OfferStatusEnum::class,
            // Enregistrés et tenus à jour par ses avis (décision 2026-11-25-accueil-a-grande-echelle).
            'reviews_avg_rating' => 'decimal:2',
            'reviews_count' => 'integer',
            'rank_score' => 'integer',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::PHOTOS)
            ->acceptsMimeTypes(OfferPhotoService::acceptedMimeTypes())
            ->useDisk('public');
    }

    /**
     * Une conversion par endroit où la photo s'affiche (`OfferPhotoService::conversions()`, décision
     * 2026-11-24-avatar-photos-offre-conversions), bornée par la largeur (`OfferPhotoService::bounds()`), produite tout
     * de suite : aucune file d'attente ne tourne.
     */
    public function registerMediaConversions(?Media $media = null): void
    {
        foreach (OfferPhotoService::conversions() as $name => $size) {
            [$width, $height] = OfferPhotoService::bounds((int) $size);
            $this->addMediaConversion((string) $name)
                ->performOnCollections(self::PHOTOS)
                ->fit(Fit::Max, $width, $height)
                ->format('webp')
                ->quality(OfferPhotoService::quality())
                ->nonOptimized()
                ->nonQueued();
        }
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        // Supprimé compris : son nom d'utilisateur reste (contrat 2026-12-22-compte-vide-au-lieu-d-efface).
        return $this->belongsTo(User::class)->withTrashed();
    }

    /**
     * @return BelongsTo<OfferCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(OfferCategory::class);
    }

    /**
     * Son adresse et l'indication propre à l'offre (décision 2026-11-19-contrat-adresse-offre-table).
     *
     * @return HasOne<OfferAddress, $this>
     */
    public function offerAddress(): HasOne
    {
        return $this->hasOne(OfferAddress::class);
    }

    /**
     * L'adresse partagée du pays, à travers `offerAddress`.
     *
     * @return HasOneThrough<Address, OfferAddress, $this>
     */
    public function address(): HasOneThrough
    {
        return $this->hasOneThrough(Address::class, OfferAddress::class, 'offer_id', 'id', 'id', 'address_id');
    }

    /**
     * Les demandes de réservation ou de visite (décision 2026-11-19-contrat-reservations).
     *
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * « Rue du Lac 4, 1200 Genève, Suisse », le pays toujours, dans la langue courante
     * (décision 2026-11-19-fiche-localisation-accordeon) ; sans adresse, `null`. Sert la
     * fiche et le calendrier.
     */
    public function fullAddress(): ?string
    {
        $address = $this->address;

        if ($address === null) {
            return null;
        }

        return implode(', ', array_filter([trim((string) $address->street), $address->subtitle()], fn (string $part): bool => $part !== '')) ?: null;
    }

    /**
     * Les indications pour trouver l'adresse (« Portail vert, 2e étage »), dans la
     * langue `$locale` ; sans indication, `null`. Sert la fiche et le calendrier.
     */
    public function indication(string $locale): ?string
    {
        $text = trim((string) $this->offerAddress?->getTranslation('indication', $locale));

        return $text === '' ? null : $text;
    }

    /**
     * Les jours bloqués par le propriétaire (décision 2026-11-19-contrat-calendrier-offre).
     *
     * @return HasMany<OfferBlockedDate, $this>
     */
    public function blockedDates(): HasMany
    {
        return $this->hasMany(OfferBlockedDate::class);
    }

    /**
     * Ses blocs d'informations, dans l'ordre (décision 2026-11-19-contrat-offer-informations).
     *
     * @return HasMany<OfferInformation, $this>
     */
    public function informations(): HasMany
    {
        return $this->hasMany(OfferInformation::class)->orderBy('position')->orderBy('id');
    }

    /**
     * Ses avis, par ses séjours (décisions 2026-11-19-contrat-avis-offres et 2026-12-08-avis-offre-par-sejour). Les
     * colonnes communes aux deux tables (`id`, `user_id`, dates) se préfixent : `offer_reviews.user_id`.
     *
     * @return HasManyThrough<OfferReview, Booking, $this>
     */
    public function reviews(): HasManyThrough
    {
        return $this->hasManyThrough(OfferReview::class, Booking::class, 'offer_id', 'booking_id');
    }

    /**
     * Le séjour de `$userId` dans ce logement à noter (décision 2026-12-07-avis-par-sejour) : le plus récent de ses
     * séjours terminés dont l'avis manque ou reste modifiable ; `null` s'il n'en a pas.
     */
    public function reviewableStay(int|string $userId): ?Booking
    {
        return Booking::query()
            ->where('offer_id', $this->getKey())
            ->where('user_id', $userId)
            ->where('type', BookingTypeEnum::STAY)
            ->completed()
            ->with(['givenOfferReview', 'givenGuestReview'])
            ->orderByDesc('check_in')
            ->orderByDesc('id')
            ->get()
            ->first(fn (Booking $stay): bool => $stay->canWriteReview(owner: false));
    }

    /**
     * Ses favoris d'avant les listes (décision 2026-11-19-contrat-vedette-favoris) : la table n'est plus lue ni écrite,
     * ses lignes ont été copiées dans les listes (décision 2026-11-27-listes-de-favoris).
     *
     * @return HasMany<OfferFavorite, $this>
     */
    public function favorites(): HasMany
    {
        return $this->hasMany(OfferFavorite::class);
    }

    /**
     * Ses places dans les listes de favoris des membres (décision 2026-11-27-listes-de-favoris).
     *
     * @return HasMany<WishlistItem, $this>
     */
    public function wishlistItems(): HasMany
    {
        return $this->hasMany(WishlistItem::class);
    }

    /**
     * Est-elle en favori de `$userId`, dans au moins une de ses listes nommées (pas « Récemment consultés », décision
     * 2026-11-27-listes-de-favoris) ? Chargé en `is_favorite`. `favorites()` (la table `offer_favorites`) n'est plus lue.
     *
     * @param  Builder<Offer>  $query
     */
    public function scopeWithFavoriteOf(Builder $query, int|string|null $userId): void
    {
        $query->withExists(['wishlistItems as is_favorite' => fn (Builder $items) => $items->whereHas(
            'wishlist',
            fn (Builder $wishlist) => $wishlist->where('user_id', $userId)->where('kind', WishlistKindEnum::CUSTOM->value),
        )]);
    }

    /** Est-elle dans au moins une liste nommée de `$userId` ? */
    public function isFavoriteOf(int|string|null $userId): bool
    {
        return $this->wishlistItems()->whereHas(
            'wishlist',
            fn (Builder $wishlist) => $wishlist->where('user_id', $userId)->where('kind', WishlistKindEnum::CUSTOM->value),
        )->exists();
    }

    /**
     * À la une maintenant : son pack « À la une » court, jusqu'à sa fin incluse (contrat 2026-12-18-mise-en-avant-par-packs ;
     * avant, `featured_until`, décision 2026-11-25-vedette-en-dates).
     *
     * @param  Builder<Offer>  $query
     */
    public function scopeFeatured(Builder $query): void
    {
        $query->whereHas('featuredPack', fn (Builder $pack) => $pack->running());
    }

    /**
     * En vedette dans sa région maintenant (en tête du carrousel de sa région) : son pack « En vedette dans la région »
     * court (contrat 2026-12-18-mise-en-avant-par-packs ; avant, `boosted_until`, décision 2026-11-25-remontee-carrousel).
     *
     * @param  Builder<Offer>  $query
     */
    public function scopeBoosted(Builder $query): void
    {
        $query->whereHas('boostedPack', fn (Builder $pack) => $pack->running());
    }

    /**
     * Pas à la une maintenant.
     *
     * @param  Builder<Offer>  $query
     */
    public function scopeNotFeatured(Builder $query): void
    {
        $query->whereDoesntHave('featuredPack', fn (Builder $pack) => $pack->running());
    }

    /**
     * Trie par la fin de son pack du type `$type` (`featured_pack_id` ou `boosted_pack_id`), la plus lointaine d'abord.
     *
     * @param  Builder<Offer>  $query
     */
    public function scopeOrderByPromotionEnd(Builder $query, string $column): void
    {
        $query->orderByDesc(SubscriptionPack::query()->select('expires_at')->whereColumn('subscription_packs.id', $query->qualifyColumn($column)));
    }

    /** @return BelongsTo<SubscriptionPack, $this> son pack « À la une » */
    public function featuredPack(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPack::class, 'featured_pack_id');
    }

    /** @return BelongsTo<SubscriptionPack, $this> son pack « En vedette dans la région » */
    public function boostedPack(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPack::class, 'boosted_pack_id');
    }

    /**
     * Ce qu'envoie le cœur plein : retirer l'offre de toutes ses listes nommées, sans message (décision
     * 2026-12-01-coeur-retrait-servi).
     */
    public function favoriteRemoval(): Submission
    {
        return Submission::toRoute('api.v1.offers.favorite.destroy', SuccessAction::STAY, '', parameters: ['offer' => $this->getKey()]);
    }

    /**
     * Ce que le cœur vide ouvre dans un panneau : la liste « Enregistrer dans une liste » et son filtre, cette offre
     * (décision 2026-12-01-panneau-favoris-servi).
     *
     * @return array{list: string, filter: array<string, string>}
     */
    public function favoritePicker(): array
    {
        return ['list' => WishlistPickerListing::name(), 'filter' => [WishlistPickerListing::OFFER => (string) $this->getKey()]];
    }

    public function isFeatured(): bool
    {
        return $this->featuredPack?->isRunning() ?? false;
    }

    public function isBoosted(): bool
    {
        return $this->boostedPack?->isRunning() ?? false;
    }

    /**
     * Moyenne et nombre d'avis : ils sont enregistrés sur l'offre (décision 2026-11-25-accueil-a-grande-echelle), rien à
     * calculer ; gardé pour les listes qui le demandent.
     *
     * @param  Builder<Offer>  $query
     */
    public function scopeWithReviewSummary(Builder $query): void {}

    /**
     * « Avis (4,7) » : le titre des avis avec la note moyenne enregistrée, dans la langue ; « Avis » sans avis
     * (décisions 2026-11-25-avis-note-dans-le-titre et 2026-11-25-liste-avis-titre-nombre).
     */
    public function reviewsTitle(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $title = (string) __('offer::offer.section_titles.reviews', [], $locale);
        if ($this->reviews_avg_rating === null) {
            return $title;
        }

        return $title.' ('.Number::format((float) $this->reviews_avg_rating, precision: 1, locale: $locale).')';
    }

    /**
     * Recalcule et enregistre sa moyenne, son nombre d'avis et son score, sans toucher à sa date de mise à jour (décision
     * 2026-11-25-accueil-a-grande-echelle) : appelé à chaque avis donné, changé ou retiré.
     */
    public function refreshReviewSummary(): void
    {
        // Les avis publiés seuls (décision 2026-12-08-avis-publie-apres-le-proprietaire).
        $count = $this->reviews()->revealed()->count();
        $average = $count === 0 ? null : round((float) $this->reviews()->revealed()->avg('rating'), 2);

        $summary = ['reviews_avg_rating' => $average, 'reviews_count' => $count, 'rank_score' => OfferRank::score($average, $count, $this->published_at)];
        static::withTrashed()->whereKey($this->getKey())->toBase()->update($summary);
        $this->forceFill($summary)->syncOriginalAttributes(array_keys($summary));
    }

    private function rankScore(): int
    {
        return OfferRank::score($this->reviews_avg_rating, (int) $this->reviews_count, $this->published_at);
    }

    /**
     * Les offres que les autres que leur auteur peuvent ouvrir (décisions 2026-11-19-contrat-paiement-visibilite-avis et
     * 2026-12-03-offre-hors-periode-fiche) : publiées et du pays courant, que leur auteur soit identifié ou non (« afficher
     * aussi une annonce même si son auteur n'est pas identifié », décision 2026-12-19-annonce-auteur-non-identifie), dans
     * leur période d'affichage ou non. Hors de sa période, sa fiche s'ouvre
     * (lien partagé, favoris) mais ne se réserve pas ; voir `isViewableByOthers()` et `scopeVisibleToOthers()`.
     *
     * @param  Builder<Offer>  $query
     */
    public function scopeViewableByOthers(Builder $query): void
    {
        $query->where($query->qualifyColumn('status'), OfferStatusEnum::PUBLISHED)
            ->visibleCountry();
    }

    /**
     * Les offres que voient les autres dans les listes (accueil, recherche, carrousels) et qu'ils peuvent réserver,
     * écrire, noter, mettre en favori : celles qu'ils peuvent ouvrir, dans leur période d'affichage (`starts_at`,
     * `expires_at`, toujours appliquée, sans condition de paiement : décisions 2026-12-03-periode-affichage-toujours et
     * 2026-12-03-offre-hors-periode-fiche). Voir `isVisibleToOthers()`.
     *
     * @param  Builder<Offer>  $query
     */
    public function scopeVisibleToOthers(Builder $query): void
    {
        // Pas celles d'un compte suspendu ou supprimé, comme hors période : sa fiche s'ouvre, sans se réserver (contrat
        // 2026-12-20-suspension-et-suite-des-signalements).
        $query->viewableByOthers()->inDisplayPeriod()
            ->whereHas('user', fn (Builder $owner) => $owner->notSuspended()->whereNull($owner->qualifyColumn('deleted_at')));
        // Ni celles d'un membre en blocage avec le lecteur, dans un sens ou l'autre (contrat 2026-12-20-bloquer-un-membre).
        $blocked = MemberBlock::idsBetweenViewer();
        if ($blocked !== []) {
            $query->whereNotIn($query->qualifyColumn('user_id'), $blocked);
        }
    }

    /** Publiée : sa période d'affichage est posée si elle manque ou est finie (décision 2026-12-03-periode-a-la-publication). */
    public function isPublishedForDisplay(): bool
    {
        return $this->status === OfferStatusEnum::PUBLISHED;
    }

    /** Combien de jours avant sa fin « Prolonger » apparaît : le réglage de la page Application (décision 2026-12-04-delai-prolonger-par-type). */
    public static function extendDays(): int
    {
        return Setting::offerExtendDays();
    }

    public function subscriptionTitle(string $locale): string
    {
        return (string) $this->getTranslation('title', $locale);
    }

    /**
     * Ses deux pastilles sur sa carte de « Mes offres » (décision 2026-12-05-deux-pastilles) : son statut, « Brouillon »,
     * « Publiée », « Archivée » ; publiée, son affichage (`displayTag()`).
     *
     * @return array{label: string, tone: string}
     */
    public function statusTag(): array
    {
        return ['label' => $this->status->label(), 'tone' => $this->status->tone()];
    }

    /**
     * Son affichage, que donne un abonnement validé (décisions 2026-12-05-deux-pastilles et
     * 2026-12-05-sans-abonnement-gratuit) : dans sa période, en vert, « Affichée jusqu'au 30 juin 2027 » et le compte à
     * rebours des derniers jours ; pas encore commencée, en gris, « Affichée à partir du … » ; finie, « Expirée le … » ;
     * sans période, « Pas affichée ». En un seul endroit : la carte, la note de la page « Abonnement ».
     *
     * @return array{label: string, tone: string}
     */
    public function displayTag(?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        if (! $this->hasDisplayPeriod()) {
            return ['label' => (string) __('offer::offer.list.not_shown', [], $locale), 'tone' => 'neutral'];
        }
        if (! $this->isDisplayStarted()) {
            return ['label' => (string) __('offer::offer.list.published_from', ['date' => $this->starts_at->copy()->locale($locale)->isoFormat('ll')], $locale), 'tone' => 'neutral'];
        }
        if (! $this->isInDisplayPeriod()) {
            return ['label' => (string) __('offer::offer.list.expired_on', ['date' => $this->expires_at->copy()->locale($locale)->isoFormat('ll')], $locale), 'tone' => 'neutral'];
        }

        return ['label' => (string) $this->displayUntilLabel($locale), 'tone' => 'success'];
    }

    /** Son affichage, en note de la page « Abonnement » (décisions 2026-12-04-page-abonnement-note-statut et 2026-12-05-deux-pastilles). */
    public function subscriptionStatusLabel(string $locale): string
    {
        return $this->displayTag($locale)['label'];
    }

    public function subscriptionDisplayTag(string $locale): array
    {
        return $this->displayTag($locale);
    }

    /**
     * « Rue Njo-Njo, 00237 Douala » : la rue, le code postal et la ville, sans le pays ; sans adresse, `null`. Sur sa carte
     * de « Mes offres » et en sous-titre de sa page « Abonnement » (décision 2026-12-04-page-abonnement-adresse).
     */
    public function addressLine(): ?string
    {
        $address = $this->address;
        if ($address === null) {
            return null;
        }

        return implode(', ', array_filter([trim((string) $address->street), trim($address->zip.' '.$address->city)], fn (string $part): bool => $part !== '')) ?: null;
    }

    /** Ses offres, supprimées comprises : il lit leur fil d'abonnement (décision 2026-12-04-fil-abonnement-partenaire-a-part). */
    /** « OF » dans la référence de ses abonnements, « STAY-CMOFSB-… » (décision 2026-12-12-references). */
    public static function subscriptionReferenceCode(): string
    {
        return 'OF';
    }

    public static function subscriptionKeysOf(User $user): array
    {
        return array_values(self::query()->withTrashed()->where('user_id', $user->getKey())->pluck('id')->all());
    }

    /** `offer_id` : ses notifications d'abonnement dans l'onglet Notifications de « Mes offres » (décision 2026-12-04-abonnements-dans-mes-offres). */
    public function subscriptionNotificationData(): array
    {
        return ['offer_id' => (int) $this->getKey()];
    }

    /** Son adresse, en sous-titre de sa page « Abonnement » (décision 2026-12-04-page-abonnement-adresse). */
    public function subscriptionLocation(string $locale): ?string
    {
        return $this->addressLine();
    }

    /** Son titre composé, la ligne du type, en sous-titre du formulaire « Prolonger » (décision 2026-12-04-page-abonnement-sous-titre). */
    public function subscriptionSubtitle(string $locale): ?string
    {
        return OfferCardTitle::of($this, $locale)[1];
    }

    /** Son auteur. */
    public function subscriptionOwners(): SupportCollection
    {
        return collect([$this->user])->filter()->values();
    }

    /** Ses packs sont ceux de son propriétaire (contrat 2026-12-14-abonnements-packs). */
    public function packHolderId(): ?int
    {
        return $this->user_id === null ? null : (int) $this->user_id;
    }

    /** Sa page dans l'app, où sont ses mises en avant (contrat 2026-12-20-partenaire-en-vedette). */
    public function promotionPageLink(): string
    {
        return AppScreen::page('offer.'.$this->getKey());
    }

    public function canHoldPackPlace(?string $type = null): bool
    {
        // Entrer dans un pack : publiée ou en brouillon. Archivée ou désactivée par l'équipe, elle n'entre plus dans aucun,
        // mais garde ceux où elle est (décision 2026-12-22-statut-sans-effet-sur-les-packs).
        return $this->status !== OfferStatusEnum::ARCHIVED && $this->status !== OfferStatusEnum::DEACTIVATED;
    }

    /** « Désactivée par l'équipe » : seule l'équipe change ce statut (contrat 2026-12-21-mesures-d-un-signalement). */
    public function isDeactivated(): bool
    {
        return $this->status === OfferStatusEnum::DEACTIVATED;
    }

    /**
     * Ce que « Réactiver » lui rend : son statut d'avant ; inconnu (désactivée avant qu'il soit retenu), brouillon, comme une
     * annonce restaurée (décision 2026-12-25-reactivee-son-statut-d-avant).
     */
    public function statusOnceReactivated(): OfferStatusEnum
    {
        return $this->status_before_deactivation ?? OfferStatusEnum::DRAFT;
    }

    /**
     * Les conversations de ses demandes, de ses échanges avec des visiteurs et de son abonnement (chantier 2026-12-08-conversations).
     *
     * @param  Builder<Conversation>  $query
     */
    public static function aboutOffer(Builder $query, int|string $offerId): void
    {
        $query->where(fn (Builder $about) => $about
            ->where(fn (Builder $bookings) => $bookings->where('conversations.topic', Conversation::TOPIC_BOOKING)
                ->where('conversations.subject_type', Conversation::typeOf(Booking::class))
                ->whereIn('conversations.subject_id', Booking::query()->select('id')->where('offer_id', $offerId)))
            ->orWhere(fn (Builder $messages) => $messages->where('conversations.topic', Conversation::TOPIC_QUESTION)
                ->where('conversations.subject_type', Conversation::typeOf(OfferQuestion::class))
                ->whereIn('conversations.subject_id', OfferQuestion::query()->select('id')->where('offer_id', $offerId)))
            // Le fil de son abonnement, pour le sujet « Abonnement » de « Messages » de sa page (décision
            // 2026-12-12-sujets-des-messages).
            ->orWhere(fn (Builder $subscription) => $subscription->where('conversations.topic', Conversation::TOPIC_SUBSCRIPTION)
                ->where('conversations.subject_type', Conversation::typeOf(self::class))
                ->where('conversations.subject_id', $offerId))
            // Le fil de sa désactivation par l'équipe : dans « Messages » de sa page, comme les autres (contrat
            // 2026-12-21-mesures-d-un-signalement, « fais la 1 comme toutes les autres annonces »).
            ->orWhere(fn (Builder $measures) => $measures->where('conversations.topic', MemberMeasure::TOPIC)
                ->where('conversations.subject_type', Conversation::typeOf(MemberMeasure::class))
                ->whereIn('conversations.subject_id', MemberMeasure::query()->select('id')->where('offer_id', $offerId))));
    }

    /**
     * Restreint `$query` (sur `conversations`) aux conversations des offres de `$userId` : leurs demandes et leurs
     * messages sur l'offre (« Messages » de la barre de « Mes offres », décision 2026-12-09-contrat-sans-notifications).
     */
    public static function aboutOffersOf(Builder $query, int|string $userId): void
    {
        $offers = self::query()->withTrashed()->select('id')->where('user_id', $userId);
        $query->where(fn (Builder $about) => $about
            ->where(fn (Builder $bookings) => $bookings->where('conversations.topic', Conversation::TOPIC_BOOKING)
                ->where('conversations.subject_type', Conversation::typeOf(Booking::class))
                ->whereIn('conversations.subject_id', Booking::query()->select('id')->whereIn('offer_id', $offers)))
            ->orWhere(fn (Builder $messages) => $messages->where('conversations.topic', Conversation::TOPIC_QUESTION)
                ->where('conversations.subject_type', Conversation::typeOf(OfferQuestion::class))
                ->whereIn('conversations.subject_id', OfferQuestion::query()->select('id')->whereIn('offer_id', $offers)))
            ->orWhere(fn (Builder $measures) => $measures->where('conversations.topic', MemberMeasure::TOPIC)
                ->where('conversations.subject_type', Conversation::typeOf(MemberMeasure::class))
                ->whereIn('conversations.subject_id', MemberMeasure::query()->select('id')->whereIn('offer_id', $offers))));
    }

    /** Le nombre de messages non lus de `$user` dans les conversations de l'offre, d'un sujet ou de tous (décisions 2026-12-12-messages-d-une-offre-liste-messages et 2026-12-12-message-non-lu). */
    public function unreadMessages(User $user, ?string $topic = null): int
    {
        $query = Conversation::query()
            ->join('conversation_participants as reader', 'reader.conversation_id', '=', 'conversations.id')
            ->where('reader.user_id', $user->getKey());
        self::aboutOffer($query, $this->getKey());
        if ($topic !== null) {
            $query->where('conversations.topic', $topic);
        }

        return (int) $query->sum('reader.unread_count');
    }

    /** Sa conversation d'abonnement, pour tous ses abonnements (chantier 2026-12-08-conversations). */
    public function conversationParticipants(string $topic): array
    {
        return $topic === Conversation::TOPIC_SUBSCRIPTION ? $this->subscriptionParticipants() : [];
    }

    public function acceptsMessages(string $topic): bool
    {
        return $topic === Conversation::TOPIC_SUBSCRIPTION;
    }

    public function conversationStepLabel(ConversationMessage $step): string
    {
        return $this->subscriptionStepLabel($step);
    }

    public function conversationPage(string $topic, User $reader): array
    {
        return $this->subscriptionPage();
    }

    /** L'abonnement d'une offre se discute avec son éditeur (décision 2026-12-09-conversation-groupe). */
    public function conversationIsGroup(string $topic): bool
    {
        return false;
    }

    /**
     * Comme pour une demande (décision 2026-12-10-carte-abonnement-comme-fil) : le titre de l'offre, puis le sous-titre du
     * fil et le statut (« Abonnement · 3 mois · Validé »).
     */
    public function conversationCard(string $topic, User $reader): array
    {
        $name = (string) $this->getTranslation('title', app()->getLocale());
        $step = $this->conversation($topic)?->messages()->reorder()->where('type', ConversationMessage::TYPE_EVENT)->latest('created_at')->latest('id')->first();
        $kind = $step instanceof ConversationMessage ? $this->subscriptionStepLabel($step) : (string) __('subscription::subscription.label');

        return ['context' => implode("\n", array_filter([$name, $this->subscriptionCardLine()])), 'name' => $name, 'photo' => $this->photoUrl('list'), 'kind' => $kind];
    }

    /** « Mes offres ». */
    public function subscriptionLink(): string
    {
        return OfferListing::link();
    }

    /**
     * Les textes de sa pastille pour `HasDisplayPeriod::displayUntilLabel()` : « Publiée jusqu'au … », « Publiée, expire
     * dans … » (décision 2026-12-03-offre-publiee-jusqu-au).
     *
     * @return array{until: string, in: string, tomorrow: string, today: string}
     */
    protected function displayUntilKeys(): array
    {
        return [
            'until' => 'offer::offer.list.published_until',
            'in' => 'offer::offer.list.expires_in',
            'tomorrow' => 'offer::offer.list.expires_tomorrow',
            'today' => 'offer::offer.list.expires_today',
        ];
    }

    /**
     * A-t-elle une réservation acceptée, pas encore terminée ? Alors elle ne se supprime pas, ne s'archive pas et ne
     * repasse pas en brouillon (contrat 2026-12-23-supprimer-ou-archiver-une-annonce).
     */
    public function hasAcceptedBookings(): bool
    {
        // Déjà chargé par la liste (`withExists`, « Mes logements ») : sans requête de plus.
        if (array_key_exists('has_accepted_bookings', $this->attributes)) {
            return (bool) $this->attributes['has_accepted_bookings'];
        }

        return $this->bookings()->acceptedNotOver()->exists();
    }

    /** « 2 réservations en attente seront refusées, et les clients prévenus. » ; `null` sans aucune. */
    public function pendingRefusalNotice(): ?string
    {
        // Déjà compté par la liste (`withCount`).
        $count = (int) ($this->attributes['pending_bookings_count'] ?? $this->bookings()->awaitingAnswer()->count());

        return self::pendingRefusalText($count);
    }

    /** La même phrase, pour un nombre de réservations déjà compté (suppression par lot). */
    public static function pendingRefusalText(int $count): ?string
    {
        return $count === 0 ? null : trans_choice('offer::offer.pending_refused', $count, ['count' => $count]);
    }

    /** Son pack de mise en avant en cours, ou en pause pendant la suspension de son annonceur : celui qui finit le plus tard. */
    public function heldPromotion(): ?SubscriptionPack
    {
        return collect([$this->featuredPack, $this->boostedPack])
            ->filter(fn (?SubscriptionPack $pack): bool => $pack !== null && ($pack->isRunning() || $pack->isPaused()))
            ->sortByDesc(fn (SubscriptionPack $pack): int => $pack->expires_at->getTimestamp())
            ->first();
    }

    /**
     * « Sa mise en avant, payée jusqu'au 17 janv. 2027, sera perdue. » ; en pause, sans sa date, qui reculera à la reprise ;
     * `null` sans aucune.
     */
    public function promotionLossNotice(): ?string
    {
        $pack = $this->heldPromotion();

        return match (true) {
            $pack === null => null,
            $pack->isPaused() => (string) __('offer::offer.space.remove_promotion_paused'),
            default => (string) __('offer::offer.space.remove_promotion', ['date' => $pack->expires_at->copy()->locale(app()->getLocale())->isoFormat('ll')]),
        };
    }

    /** Supprimée : le jour à partir duquel elle est effacée pour de bon ; sinon `null`. */
    public function erasedFrom(): ?Carbon
    {
        return $this->deleted_at?->copy()->addMonthsNoOverflow(Setting::offerPurgeMonths());
    }

    /** Au back-office : « Supprimée le 3 janv. 2027. Effacée pour de bon à partir du 3 janv. 2028… » ; sinon `null`. */
    public function purgeNotice(): ?string
    {
        $erased = $this->erasedFrom();
        if ($erased === null) {
            return null;
        }
        $locale = app()->getLocale();

        return (string) __('offer::offer.purge.notice', [
            'deleted' => $this->deleted_at->copy()->locale($locale)->isoFormat('ll'),
            'date' => $erased->locale($locale)->isoFormat('ll'),
        ]);
    }

    /**
     * Supprimée, d'où que ce soit (l'app, le back-office, un lot) : jamais avec une réservation acceptée ; celles en
     * attente sont refusées, leurs clients prévenus. Tout passe, ou rien (contrat
     * 2026-12-23-supprimer-ou-archiver-une-annonce).
     */
    public function delete(): ?bool
    {
        return DB::transaction(function (): ?bool {
            if ($this->exists && ! $this->trashed() && ! $this->isForceDeleting()) {
                app(BookingService::class)->withdraw($this);
            }

            return parent::delete();
        });
    }

    /** La règle de `scopeViewableByOthers()`, pour une offre chargée : sa fiche s'ouvre pour les autres. */
    public function isViewableByOthers(): bool
    {
        if ($this->status !== OfferStatusEnum::PUBLISHED) {
            return false;
        }

        // Son auteur identifié ou non (décision 2026-12-19-annonce-auteur-non-identifie).
        return $this->isInCountry();
    }

    /** La règle de `scopeVisibleToOthers()`, pour une offre chargée : dans les listes, et elle se réserve. */
    public function isVisibleToOthers(): bool
    {
        if (! $this->isViewableByOthers()) {
            return false;
        }
        if (! $this->hasAvailableAuthor()) {
            return false;
        }

        return $this->isInDisplayPeriod();
    }

    /** Son auteur ni suspendu, ni supprimé, ni en blocage avec le lecteur. */
    public function hasAvailableAuthor(): bool
    {
        // Suspendu ou supprimé : comme hors période (contrat 2026-12-20-suspension-et-suite-des-signalements).
        if ($this->user?->hasPage() === false) {
            return false;
        }

        // En blocage : comme hors période, sa fiche dit « Plus disponible » (contrat 2026-12-20-bloquer-un-membre).
        return ! in_array((int) $this->user_id, MemberBlock::idsBetweenViewer(), true);
    }

    /**
     * Ses photos pour l'en-tête d'une page (la sienne, celle d'une réservation) : `photos` à la taille du carrousel de la
     * fiche, `gallery` à celle de la galerie plein écran (décision 2026-12-18-reserves-app-espaces-et-galerie).
     *
     * @return array{photos: list<string>, gallery: list<string>}
     */
    public function headerPhotos(): array
    {
        $urls = fn (string $conversion): array => array_values(array_map(fn (string $url): string => (string) MediaUrl::onRequestHost($url), $this->photoUrls($conversion)));

        return ['photos' => $urls('detail'), 'gallery' => $urls('web')];
    }

    /**
     * Ses avis s'affichent-ils ? Seulement tant qu'elle est publiée.
     */
    public function showsReviews(): bool
    {
        // Pas d'avis sur une offre à vendre (décision 2026-12-06-vente-arbitrages-audit).
        return $this->status === OfferStatusEnum::PUBLISHED && app(DomainRegistry::class)->active()?->isSale($this) !== true;
    }

    /**
     * L'adresse de sa première photo (décision 2026-11-18-liste-photo-barre-connecte), ou `null` ; avec `$conversion`
     * (`web`, `detail`, `list`, `home`, `form`), celle de sa conversion (décision 2026-11-24-avatar-photos-offre-conversions).
     */
    public function photoUrl(?string $conversion = null): ?string
    {
        $media = $this->getFirstMedia(self::PHOTOS);
        if ($media === null) {
            return null;
        }

        return self::mediaUrl($media, $conversion);
    }

    /**
     * Les adresses de ses photos, dans l'ordre, à la conversion `$conversion`.
     *
     * @return list<string>
     */
    public function photoUrls(?string $conversion = null): array
    {
        return $this->getMedia(self::PHOTOS)->map(fn (Media $media): string => self::mediaUrl($media, $conversion))->values()->all();
    }

    /**
     * L'adresse d'une photo : celle de sa conversion `$conversion`, ou celle de la photo tant que la conversion n'est
     * pas produite (photo enregistrée avant elle).
     */
    public static function mediaUrl(Media $media, ?string $conversion): string
    {
        if ($conversion === null) {
            return $media->getUrl();
        }
        if (! $media->hasGeneratedConversion($conversion)) {
            return $media->getUrl();
        }

        return $media->getUrl($conversion);
    }

    /** Jusqu'à combien de jours avant l'arrivée un client peut annuler son séjour (décision 2026-12-25-regle-d-annulation-en-jours). */
    public function cancelDays(): int
    {
        return self::cancelDaysOf($this->details);
    }

    /**
     * La règle d'annulation dans des détails (ceux d'une annonce, ou leur copie dans une réservation) ; sans elle, la veille.
     *
     * @param  array<string, mixed>|null  $details
     */
    public static function cancelDaysOf(?array $details): int
    {
        return max(self::CANCEL_DAYS_DEFAULT, (int) ($details['cancel_days'] ?? self::CANCEL_DAYS_DEFAULT));
    }

    /**
     * Valeur brute d'un attribut du domaine (par langue s'il est traduisible).
     */
    public function detail(string $name): mixed
    {
        return ($this->details ?? [])[$name] ?? null;
    }

    /**
     * Valeur d'un attribut du domaine dans une langue : la sienne, sinon la langue
     * d'origine de l'offre, la langue par défaut, une autre. Un attribut non traduit est rendu tel quel, une
     * liste aussi (les équipements choisis) : seules les traductions sont rangées
     * par langue.
     */
    public function detailIn(string $name, string $locale): mixed
    {
        $value = $this->detail($name);

        if (! is_array($value) || array_is_list($value)) {
            return $value;
        }

        // La langue demandée, puis d'origine, puis par défaut, puis une autre.
        return $value[$locale] ?? ($this->locale !== null ? ($value[$this->locale] ?? null) : null) ?? $value[Locales::default()] ?? (reset($value) ?: null);
    }
}
