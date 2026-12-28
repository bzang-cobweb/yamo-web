<?php

namespace Modules\Offer\Http\Resources;

use App\Models\Setting;
use App\Support\Currency;
use App\Support\MediaUrl;
use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\AppScreen;
use Bza\Form\Support\DisplayTime;
use Bza\Form\Support\ShortCount;
use Bza\Form\Support\Submission;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Offer\Domains\Domain;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Forms\OfferBookingForm;
use Modules\Offer\Forms\OfferMessageForm;
use Modules\Offer\Forms\OfferReportForm;
use Modules\Offer\Forms\OfferReviewForm;
use Modules\Offer\Lists\OfferCardTitle;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferInformation;
use Modules\Offer\Models\OfferQuestion;
use Modules\Offer\Models\OfferReview;

/**
 * La fiche d'une offre, telle que l'app l'affiche sans connaître le domaine
 * (décision 2026-11-18-fiche-offre). Textes dans la langue de la requête. La rue
 * n'est jamais servie : la ville seulement.
 *
 * @property Offer $resource
 */
class OfferDetailResource extends JsonResource
{
    /** Où l'app ouvre un lien servi : dans un panneau ou sur une page (décision 2026-12-06-ouverture-servie). */
    public const OPENS_IN_SHEET = 'sheet';

    public const OPENS_IN_PAGE = 'page';

    /**
     * Les sections ajoutées par `addSection()`, dans l'ordre de `offer.sections`.
     *
     * @var list<array<string, mixed>>
     */
    private array $sections = [];

    /**
     * @return array{id: string, title: string, composed_title: string|null, price: array{label: string, value: string}|null, location: string|null, address: string|null, indication: string|null, photos: list<string>, description: string|null, facts: list<array{label: string, value: string}>, rules: list<array{label: string, value: string}>, informations: list<array{id: string, title: string, description: string}>, sections: list<array{key: string, open: bool}>, published_at: string|null, status: array{value: string, label: string, tone: string}|null, favorite: array{active: bool, endpoint: string}|null, delete: array{label: string, confirm: string, method: string, endpoint: string, destructive: bool, success: array{action: string, message: string}}|null, reviews: array{average: float|null, count: int, latest: list<array{id: string, author: string, author_location: string|null, rating: float, comment: string, created_at: string|null}>, mine: array{rating: float, comment: string}|null, can_review: bool, write: array{link: string, opens_in: string}|null, delete: array{label: string, confirm: string, method: string, endpoint: string, destructive: bool, success: array{action: string, message: string}}|null}|null}
     */
    public function toArray(Request $request): array
    {
        $offer = $this->resource;
        $domain = app(DomainRegistry::class)->require();
        $locale = app()->getLocale();
        $owner = (int) $request->user('sanctum')?->getAuthIdentifier() === (int) $offer->user_id;
        // Adresse masquée par le propriétaire : ni adresse, ni ville, ni indication, donc pas de bloc « Localisation » ;
        // lui voit toujours tout (décisions 2026-11-21-afficher-adresse et 2026-11-24-adresse-masquee-sans-ville).
        // « Après une demande acceptée » : pas sur la fiche (décision 2026-11-29-consentements).
        $located = $owner || $offer->showsAddressPublicly();
        $address = $located ? $this->address($offer) : null;
        $indication = $located ? $this->indication($offer, $locale) : null;
        $facts = $this->facts($offer, $domain, $locale);
        // Une vente ou un terrain n'a pas de règles, ni l'âge minimum de l'application : pas de section « Règles »
        // (décisions 2026-12-06-vente-sans-regles et 2026-12-06-terrain-sans-regles).
        $rules = ! $domain->hasRules($offer) ? [] : [...$this->minimumAge(), ...array_values($this->displayed($offer, $domain, $locale, fn (string $name): bool => in_array($name, $domain->ruleAttributes(), true)))];
        $informations = $this->informations($offer, $locale);
        $reviews = $this->reviews($offer, $request);
        $description = $offer->getTranslation('description', $locale) ?: null;
        $publisher = $this->publisher($offer, $locale, $request->user('sanctum'));

        // Les sections de la fiche, dans l'ordre et l'ouverture de `offer.sections` ; une section sans contenu (`null`)
        // n'est pas ajoutée.
        $this->sections = [];
        // Hors de sa période d'affichage, ou son auteur suspendu, pour les autres : ni « Réserver » ni « Envoyer un
        // message » (décision 2026-12-03-offre-hors-periode-fiche) ; « Plus disponible » à la place de « Réserver »,
        // plus de bloc « Disponibilité » (décision 2026-12-20-plus-disponible-dans-la-barre).
        $unavailable = ! $owner && ! $offer->isVisibleToOthers();
        foreach ((array) config('offer.sections', []) as $group => $open) {
            $open = (bool) $open;
            match ((string) $group) {
                // Qui publie l'offre (décision 2026-11-25-fiche-publiee-par), et son bouton « Envoyer un message », ou
                // `null` (décision 2026-11-26-messages-editeur).
                'publisher' => $this->addSection('publisher', 'rows', $open, $publisher === [] ? null : ['rows' => $publisher, 'action' => $unavailable ? null : $this->publisherAction($offer, $owner, $request->user('sanctum'))]),
                'facts' => $this->addSection('facts', 'rows', $open, $facts === [] ? null : ['rows' => $facts]),
                'location' => $this->addSection('location', 'text', $open, $address === null ? null : ['text' => $address, 'note' => $indication]),
                // La description, une section à elle (décision 2026-11-22-fiche-sections-ordre).
                'description' => $this->addSection('description', 'text', $open, $description === null ? null : ['text' => $description, 'note' => null]),
                'rules' => $this->addSection('rules', 'rows', $open, $rules === [] ? null : ['rows' => $rules]),
                'reviews' => $this->addSection('reviews', 'reviews', $open, $reviews === null ? null : [], $offer->reviewsTitle($locale)),
                // Un bloc d'informations, une section à lui, avec l'ouverture réglée pour `informations`.
                'informations' => $this->addInformations($informations, $open),
                default => $this,
            };
        }

        return [
            'id' => (string) $offer->getKey(),
            'title' => (string) $offer->getTranslation('title', $locale),
            /** Le slug, tiré du titre (décision 2026-11-25-slug-url-offres-partenaires) ; `null` sans titre. */
            'url' => $offer->getTranslation('url', $locale) ?: null,
            /**
             * Le titre composé, la ligne du type (« Location meublée · Studio · Douala »), sous le titre (décision
             * 2026-11-22-fiche-titres-centres) ; puis, quand elle est montrée, l'adresse sur sa ligne (« page détail offre
             * afficher l'adresse après le titre composé ») ; `null` : aucun des deux.
             */
            'composed_title' => implode("\n", array_filter([OfferCardTitle::of($offer, $locale)[1], $address])) ?: null,
            /** Prix formaté avec son unité (« 60 000 FCFA / jour ») et son libellé (« Loyer ») ; `null` sans prix. */
            'price' => $offer->price === null ? null : [
                'label' => $domain->priceLabelFor($offer),
                'value' => (string) $domain->formattedPrice($offer, $locale),
            ],
            /** La ville ; jamais la rue. */
            'location' => $offer->address?->city,
            /** Indications sur l'adresse écrites par le propriétaire, ou `null`. */
            // L'adresse complète, rue comprise (décision 2026-11-19-fiche-localisation).
            'address' => $address,
            // L'indication propre à l'offre (décision 2026-11-19-contrat-adresse-offre-table).
            'indication' => $indication,
            /** Toutes les photos, dans l'ordre, sur l'hôte de la requête. */
            'photos' => $this->photos($offer),
            /** Les mêmes photos, dans le même ordre, en grand : la galerie plein écran (décision 2026-11-25-galerie-plein-ecran). */
            'gallery' => $this->photos($offer, 'web'),
            'description' => $description,
            /** Caractéristiques lisibles : celles que le domaine place en tête (`leadingFacts`), puis la catégorie, la ville et les attributs renseignés du domaine. */
            'facts' => $facts,
            /** Règles lisibles : l'âge minimum de l'application s'il est réglé (décision 2026-11-19-age-minimum-de-l-app), puis les règles renseignées de l'offre, dans l'ordre du domaine (décision 2026-11-19-contrat-regles-informations). */
            'rules' => $rules,
            /** Blocs d'informations, dans l'ordre (décision 2026-11-19-contrat-offer-informations) : titre et description dans la langue demandée, retours à la ligne gardés. */
            'informations' => $informations,
            'published_at' => $offer->published_at?->toIso8601String(),
            /** Plus de date de publication sur la fiche (« page publique annonce enlever la date de publication », décision 2026-12-19-fiche-sans-date-de-publication). */
            'published_on' => null,
            /** Plus de statut sur la fiche, même pour son propriétaire : il est sur la carte de « Mes offres » (décision 2026-12-04-barre-fiche-sans-proprietaire). */
            'status' => null,
            /** Les avis (décision 2026-11-19-contrat-avis-offres) : moyenne, nombre, 5 derniers, le sien, s'il peut en donner un, et le retrait du sien ; `null` pour une offre non publiée. */
            'reviews' => $reviews,
            /**
             * Les sections repliables de la fiche, construites par Laravel (décision
             * 2026-11-19-sections-construites-laravel) : dans l'ordre et l'ouverture de
             * `offer.sections`, seulement celles qui ont un contenu. Chacune porte son
             * type (`rows` : lignes « libellé — valeur » ; `text` : un texte et une note ;
             * `reviews` : les avis de `reviews`), son titre et son contenu ; un bloc
             * d'informations est une section `text` à lui seul.
             */
            'sections' => $this->sections(),
            /** Bouton de la barre fixe (décision 2026-11-19-contrat-reservations) : « Réserver » (séjour) ou « Demander une visite », et le formulaire à ouvrir avec l'offre ; `null` si le domaine ne le propose pas. Un visiteur non connecté le voit aussi : l'app le mène d'abord à la connexion. */
            'booking' => $this->booking($offer, $domain),
            /** Annonce plus disponible pour ce membre (hors période ou auteur suspendu) : le texte d'un bouton gris, inactif, à la place de « Réserver » (décision 2026-12-20-plus-disponible-dans-la-barre) ; `null` sinon. */
            'unavailable' => $unavailable ? (string) __('offer::offer.unavailable.tag', [], $locale) : null,
            /** La barre du bas est la même pour tous, son propriétaire compris : plus de « Modifier » ni de « Retirer », ils sont dans le menu de la carte de « Mes offres » (décision 2026-12-04-barre-fiche-sans-proprietaire). */
            'edit' => null,
            'delete' => null,
            /** Cœur de favori d'un membre connecté : plein si `active` ; PUT/DELETE sur `endpoint` ; `null` pour un visiteur, sa propre offre ou une offre non publiée. */
            'favorite' => $this->favorite($offer, $request),
            /**
             * Les liens discrets en bas de la fiche, comme en bas de la page d'un membre (contrat
             * 2026-12-21-signaler-une-annonce) : « Signaler l'annonce » (formulaire en panneau), ou « Voir mon
             * signalement » une fois signalée ; aucun pour un visiteur, son annonceur ou une annonce hors ligne.
             */
            'links' => $this->links($offer, $request->user('sanctum')),
        ];
    }

    /** @return list<array<string, string>> */
    private function links(Offer $offer, mixed $viewer): array
    {
        if (! $viewer instanceof User || ! $viewer->can('report', $offer)) {
            return [];
        }

        $report = OfferReportForm::reportOf($viewer, $offer);

        return [$report !== null
            ? ['label' => (string) __('auth::report.see'), 'link' => $report->threadLink(), 'opens_in' => AppScreen::PAGE]
            : ['label' => (string) __('offer::report.link'), 'form' => OfferReportForm::name(), 'record' => (string) $offer->getKey(), 'opens_in' => AppScreen::SHEET]];
    }

    /**
     * @return array{average: float|null, count: int, latest: list<array{id: string, author: string, author_location: string|null, rating: float, comment: string, created_at: string|null}>, mine: array{rating: float, comment: string}|null, can_review: bool, write: array{link: string, opens_in: string}|null, delete: array{label: string, confirm: string, method: string, endpoint: string, destructive: bool, success: array{action: string, message: string}}|null}|null
     */
    private function reviews(Offer $offer, Request $request): ?array
    {
        if (! $offer->showsReviews()) {
            return null;
        }

        $user = $request->user('sanctum');
        // Les avis publiés ; le sien, à part (décision 2026-12-08-avis-publie-apres-le-proprietaire).
        $count = $offer->reviews()->revealed()->count();
        $average = $offer->reviews()->revealed()->avg('rating');
        // Son avis le plus récent ; le séjour à noter, s'il en a un (décision 2026-12-07-avis-par-sejour).
        $mine = $user === null ? null : $offer->reviews()->where('offer_reviews.user_id', $user->getAuthIdentifier())->latest('offer_reviews.updated_at')->latest('offer_reviews.id')->first();
        $stay = $user !== null && Gate::forUser($user)->allows('review', $offer) ? $offer->reviewableStay($user->getAuthIdentifier()) : null;
        $latest = [];

        // Même forme que la liste complète (`OfferReviewResource`).
        foreach ($offer->reviews()->revealed()->with('user')->latest('offer_reviews.updated_at')->latest('offer_reviews.id')->limit((int) config('offer.reviews_shown', 1))->get() as $review) {
            /** @var OfferReview $review */
            $latest[] = (new OfferReviewResource($review))->toArray($request);
        }

        return [
            'average' => $count === 0 ? null : round((float) $average, 1),
            'count' => $count,
            'latest' => $latest,
            'mine' => $mine === null ? null : ['rating' => $mine->rating, 'comment' => $mine->comment],
            'can_review' => $stay !== null,
            // Écrire ou modifier son avis : le formulaire et où il s'ouvre, décidés par le serveur (décision
            // 2026-12-06-ouverture-servie) ; `null` quand il ne peut pas en donner.
            'write' => $stay !== null
                ? ['link' => AppScreen::form(OfferReviewForm::name(), $stay->getKey()), 'opens_in' => self::OPENS_IN_SHEET]
                : null,
            /** Le bouton qui ouvre tous les avis : « Voir l'avis » pour un seul, « Voir tous les 3 avis » ; `null` sans avis. */
            'all_label' => $count === 0 ? null : trans_choice('offer::review.see_all', $count, ['count' => ShortCount::format($count)]),
            /**
             * « Voir tous les avis » ouvre ce panneau, à sa hauteur maximale, titré « Avis » (décision
             * 2026-12-02-avis-en-panneau-servi) ; absent : la page des avis, comme avant.
             */
            'all_panel' => ['name' => 'offer.reviews', 'title' => __('offer::review.resource.plural')],
            /** Retirer son avis : libellé, confirmation et envoi ; `null` sans avis. */
            // Plus une fois les deux avis donnés (décision 2026-12-08-avis-figes-une-fois-les-deux-donnes).
            'delete' => $mine === null || Gate::forUser($user)->denies('deleteReview', $offer) ? null : [
                'label' => __('offer::review.delete'),
                'confirm' => __('offer::review.delete_confirm'),
                ...Submission::toRoute('api.v1.offers.review.destroy', SuccessAction::BACK, __('offer::review.deleted'), destructive: true, parameters: ['offer' => $offer->getKey()])->toArray(),
            ],
        ];
    }

    /**
     * @return array{active: bool, remove: array<string, mixed>, list: string, filter: array<string, string>}|null
     */
    private function favorite(Offer $offer, Request $request): ?array
    {
        $user = $request->user('sanctum');

        if ($user === null) {
            return null;
        }
        // Hors de sa période d'affichage, le cœur plein seul, pour la retirer (décision 2026-12-03-offre-hors-periode-fiche).
        $active = $offer->isFavoriteOf($user->getAuthIdentifier());
        $gate = Gate::forUser($user);
        if (! $gate->allows('favorite', $offer) && ! ($active && $gate->allows('unfavorite', $offer))) {
            return null;
        }

        return [
            'active' => $active,
            // Ce qu'envoie le cœur plein (décision 2026-12-01-coeur-retrait-servi).
            'remove' => $offer->favoriteRemoval()->toArray(),
            // Le panneau du cœur vide, une liste servie (décision 2026-12-01-panneau-favoris-servi).
            ...$offer->favoritePicker(),
        ];
    }

    /**
     * « Rue du Lac 4, 1200 Genève, Suisse », le pays toujours, dans la langue de la
     * requête (décision 2026-11-19-fiche-localisation-accordeon) ; sans adresse, `null`.
     */
    private function address(Offer $offer): ?string
    {
        return $offer->fullAddress();
    }

    /**
     * @return list<string>
     */
    private function photos(Offer $offer, string $conversion = 'detail'): array
    {
        // La fiche : ses photos à la taille du carrousel (décision 2026-11-24-avatar-photos-offre-conversions) ; la
        // galerie plein écran, à celle du web (décision 2026-11-25-galerie-plein-ecran).
        return array_map(fn (string $url): string => (string) MediaUrl::onRequestHost($url), $offer->photoUrls($conversion));
    }

    /**
     * @return list<array{label: string, value: string}>
     */
    private function facts(Offer $offer, Domain $domain, string $locale): array
    {
        // Par nom : la catégorie, puis les attributs. La ville n'y est plus : elle est dans
        // l'adresse du bloc « Localisation » (décision 2026-11-19-fiche-sans-ville).
        $facts = [];
        if ($offer->category !== null) {
            $facts['category_id'] = ['label' => __('offer::offer.category'), 'value' => $offer->category->path()];
        }

        // Les attributs, sans les règles ni le texte libre, servis à part (décision 2026-11-19-contrat-regles-informations).
        $apart = $domain->ruleAttributes();
        $facts = [...$facts, ...$this->displayed($offer, $domain, $locale, fn (string $name): bool => ! in_array($name, $apart, true))];
        // Ce que le domaine y ajoute ou en retire (le loyer mensuel d'un logement, décision 2026-11-20-fiche-loyer-caution).
        $facts = $domain->adjustFacts($offer, $facts, $locale);

        // Celles que le domaine place en tête, puis les autres dans leur ordre.
        $leading = array_intersect_key(array_flip($domain->leadingFacts()), $facts);

        return array_values([...array_replace($leading, array_intersect_key($facts, $leading)), ...array_diff_key($facts, $leading)]);
    }

    /**
     * @return array{type: string, label: string, form: string}|null
     */
    private function booking(Offer $offer, Domain $domain): ?array
    {
        $types = $domain->bookingTypes($offer);
        $type = $types[0] ?? null;

        // Son propriétaire aussi voit le bouton et le prix (décision 2026-12-04-barre-fiche-sans-proprietaire).
        if ($type === null || ! $offer->isVisibleToOthers()) {
            return null;
        }

        // Le serveur décide où s'ouvre le formulaire : `link` et `opens_in` (`sheet` : un panneau ; `page` : une page) ;
        // ici un panneau, à la hauteur de ses champs (décision 2026-12-06-ouverture-servie). `form` reste pour les apps
        // plus anciennes, qui ouvrent une page.
        return [
            'type' => $type->value,
            // Séjour ou visite au choix (une meublée) : « Demander » ; une visite seule : « Demander une visite » (décision
            // 2026-12-06-contrat-vente).
            'label' => count($types) > 1 ? (string) __('offer::booking.actions.any') : $type->actionLabel(),
            'form' => OfferBookingForm::name(),
            'link' => AppScreen::form(OfferBookingForm::name(), $offer->getKey()),
            'opens_in' => self::OPENS_IN_SHEET,
        ];
    }

    /**
     * L'âge minimum de l'application (réglage du back-office), en tête des règles de
     * toute offre ; rien s'il n'est pas réglé.
     *
     * @return list<array{label: string, value: string}>
     */
    private function minimumAge(): array
    {
        $age = Setting::minimumAge();

        return $age === null ? [] : [['label' => (string) __('settings.minimum_age'), 'value' => $age.' '.__('settings.years')]];
    }

    /**
     * Les attributs renseignés et visibles dont le nom passe `$keep`, lisibles, par nom.
     *
     * @param  callable(string): bool  $keep
     * @return array<string, array{label: string, value: string}>
     */
    private function displayed(Offer $offer, Domain $domain, string $locale, callable $keep): array
    {
        // Un montant prend le symbole de la devise de l'offre, sinon de son pays (« 5 000 FCFA / mois »).
        $symbol = Currency::symbol($offer->currency, $locale);
        $values = [];
        $details = $domain->detailValues($offer);

        foreach ($domain->attributes() as $field) {
            // Un attribut masqué par sa condition (les charges d'un meublé, ce qui n'est pas d'une vente) n'est pas affiché.
            if (! $keep($field->name) || ! $field->isVisibleFor($details)) {
                continue;
            }
            // Les cases d'une catégorie : une ligne « Oui » par case cochée, sous son nom (décision 2026-11-25-cases-par-categories).
            if (array_key_exists($field->name, $domain->flagGroups())) {
                $names = $field->optionLabels();
                // Les équipements : une ligne, leurs noms à la suite (décision 2026-11-25-equipements-en-categories).
                if (in_array($field->name, $domain->flagsAsList(), true)) {
                    $checked = array_map(fn (string $id): string => (string) ($names[$id] ?? $id), $domain->checkedFlags($offer, $field->name));
                    if ($checked !== []) {
                        $values[$field->name] = ['label' => (string) $field->getLabel(), 'value' => implode(', ', $checked)];
                    }

                    continue;
                }
                foreach ($domain->checkedFlags($offer, $field->name) as $id) {
                    $values['flag-'.$id] = ['label' => (string) ($names[$id] ?? $id), 'value' => (string) __('offer::rental.rules.yes', [], $locale)];
                }

                continue;
            }
            // Sans « / mois » : le libellé le dit (« Charges mensuelles », décision 2026-11-19-charges-sans-par-mois).
            $value = $field->inCurrency($symbol, withPer: false)->displayValue($offer->detail($field->name), $locale);

            if ($value !== null) {
                $values[$field->name] = ['label' => (string) $field->getLabel(), 'value' => $value];
            }
        }

        return $values;
    }

    /**
     * Ajoute une section de la fiche : sa clé, son type (`rows`, `text`, `reviews`), son ouverture, son contenu et son
     * titre (par défaut celui de `offer::offer.section_titles.<clé>`). Sans contenu (`null`), rien n'est ajouté.
     *
     * @param  array<string, mixed>|null  $content
     */
    private function addSection(string $key, string $type, bool $open, ?array $content, ?string $title = null): static
    {
        if ($content === null) {
            return $this;
        }

        $this->sections[] = [
            'key' => $key,
            'type' => $type,
            'title' => $title ?? (string) __('offer::offer.section_titles.'.$key),
            'open' => $open,
            ...$content,
        ];

        return $this;
    }

    /**
     * Ajoute les blocs d'informations, une section `text` chacun (clé `information-{id}`, son titre), avec l'ouverture
     * réglée pour `informations` (décision 2026-11-19-contrat-offer-informations).
     *
     * @param  list<array{id: string, title: string, description: string}>  $informations
     */
    private function addInformations(array $informations, bool $open): static
    {
        foreach ($informations as $information) {
            $this->addSection('information-'.$information['id'], 'text', $open, ['text' => $information['description'], 'note' => null], $information['title']);
        }

        return $this;
    }

    /**
     * Les sections ajoutées (décisions 2026-11-19-sections-fiche-laravel et 2026-11-19-sections-construites-laravel) ;
     * si aucune n'est ouverte, la première l'est.
     *
     * @return list<array{key: string, type: string, title: string, open: bool, rows?: list<array{label: string, value: string}>, text?: string, note?: string|null, action?: array{label: string, link: string}|null}>
     */
    private function sections(): array
    {
        $sections = $this->sections;

        if ($sections !== [] && ! in_array(true, array_column($sections, 'open'), true)) {
            $sections[0]['open'] = true;
        }

        return $sections;
    }

    /**
     * « Éditeur » (décision 2026-11-25-fiche-publiee-par) : le prénom de l'auteur seul, depuis quand il est membre, au
     * format court des avis (« 19 nov. 2026 », décision 2026-11-25-editeur-date-comme-avis), et s'il est identifié par l'équipe (décision 2026-11-25-identification). Sans auteur : rien.
     *
     * Son nom mène à sa page de profil, pour tout membre connecté (« lien juste sur le nom qui va sur la page de profil »,
     * décision 2026-12-19-fiche-annonceur-lien-profil) ; caché, le minimum (décision 2026-12-19-profil-minimal).
     *
     * @return list<array{label: string, value: string, link?: string}>
     */
    private function publisher(Offer $offer, string $locale, mixed $reader = null): array
    {
        $author = $offer->user;
        if ($author === null) {
            return [];
        }
        // Pour tout membre connecté, lui compris (décision 2026-12-19-fiche-annonceur-sans-restriction) : caché, son
        // profil montre le minimum (décision 2026-12-19-profil-minimal).
        // Suspendu ou supprimé : son nom sans lien, sa page ne s'ouvre plus (décision 2026-12-22-membre-suspendu-sans-lien-profil).
        $profile = $reader instanceof User && $author->hasPage() ? ['link' => '/members/'.$author->getKey()] : [];

        return array_values(array_filter([
            filled($author->display_name) ? ['label' => __('offer::offer.publisher.name', [], $locale), 'value' => (string) $author->display_name, ...$profile] : null,
            $author->created_at === null ? null : ['label' => __('offer::offer.publisher.since', [], $locale), 'value' => (string) DisplayTime::date($author->created_at, 'll', $locale)],
            ['label' => __('offer::offer.publisher.identified', [], $locale), 'value' => __($author->isIdentified() ? 'offer::offer.publisher.yes' : 'offer::offer.publisher.no', [], $locale)],
        ]));
    }

    /**
     * Le bouton de la section « Éditeur » (décision 2026-11-26-messages-editeur) : « Envoyer un message » et le formulaire
     * `offer.message` lié à l'offre, pour tout lecteur sauf l'éditeur, visiteur non connecté compris (le formulaire
     * demande la connexion, comme « Réserver ») ; `null` pour l'éditeur. Un membre qui a déjà écrit à l'éditeur au sujet
     * de cette offre retrouve leur conversation : la page de sa dernière notification (décision
     * 2026-11-27-message-vers-conversation).
     *
     * @return array{label: string, link: string}|null
     */
    private function publisherAction(Offer $offer, bool $owner, mixed $reader): ?array
    {
        // L'annonceur sur sa propre annonce : le même bouton, le même formulaire (« envoyer message ouvre le formulaire
        // même si c'est l'annonceur », décision 2026-12-19-fiche-annonceur-sans-restriction).
        if ($owner) {
            return ['label' => (string) __('offer::message.action'), 'link' => AppScreen::form(OfferMessageForm::name(), $offer->getKey()), 'opens_in' => self::OPENS_IN_SHEET];
        }

        // Son échange sur cette offre, s'il en a un (chantier 2026-12-08-conversations).
        $conversation = $reader instanceof User
            ? OfferQuestion::query()->where('offer_id', $offer->getKey())->where('user_id', $reader->getKey())->first()?->conversationLinkFor(Conversation::TOPIC_QUESTION, $reader)
            : null;

        // La conversation déjà ouverte : sa page ; sinon le formulaire, dans un panneau (décision 2026-12-06-ouverture-servie).
        return $conversation !== null
            ? ['label' => (string) __('offer::message.action'), 'link' => $conversation, 'opens_in' => self::OPENS_IN_PAGE]
            : ['label' => (string) __('offer::message.action'), 'link' => AppScreen::form(OfferMessageForm::name(), $offer->getKey()), 'opens_in' => self::OPENS_IN_SHEET];
    }

    /**
     * Les blocs d'informations, dans l'ordre, dans la langue `$locale`.
     *
     * @return list<array{id: string, title: string, description: string}>
     */
    private function informations(Offer $offer, string $locale): array
    {
        $informations = [];

        foreach ($offer->informations as $information) {
            /** @var OfferInformation $information */
            $informations[] = [
                'id' => (string) $information->getKey(),
                'title' => (string) $information->getTranslation('title', $locale),
                'description' => (string) $information->getTranslation('description', $locale),
            ];
        }

        return $informations;
    }

    /**
     * L'indication de l'adresse, traduite : dans la langue demandée, sinon d'origine
     * (décision 2026-11-19-indication-traduisible) ; `null` sans indication.
     */
    private function indication(Offer $offer, string $locale): ?string
    {
        return $offer->indication($locale);
    }
}
