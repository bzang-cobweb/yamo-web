<?php

namespace Modules\Offer\Support;

use App\Support\AppLink;
use App\Support\MediaUrl;
use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\AppScreen;
use Bza\Form\Support\ShortCount;
use Bza\Form\Support\Submission;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Modules\Auth\Models\User;
use Modules\Conversation\Lists\ConversationListing;
use Modules\Conversation\Models\Conversation;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Enums\OfferStatusEnum;
use Modules\Offer\Enums\WishlistKindEnum;
use Modules\Offer\Forms\OfferDeleteForm;
use Modules\Offer\Forms\OfferForm;
use Modules\Offer\Lists\MyReviewsListing;
use Modules\Offer\Lists\OfferCardTitle;
use Modules\Offer\Lists\OfferSpaceBookingListing;
use Modules\Offer\Lists\OfferSpaceConversationListing;
use Modules\Offer\Lists\OfferSpacePricingListing;
use Modules\Offer\Lists\OfferSpaceReviewListing;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\WishlistItem;
use Modules\Offer\Services\OfferCalendar;
use Modules\Offer\Services\OfferStatistics;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Forms\PackCancelExtensionForm;
use Modules\Subscription\Forms\PackDeleteForm;
use Modules\Subscription\Forms\PackPaymentForm;
use Modules\Subscription\Forms\PackTakeForm;
use Modules\Subscription\Forms\SubscriptionExtendForm;
use Modules\Subscription\Lists\OfferPricingListing;
use Modules\Subscription\Services\SubscriptionService;
use Modules\Subscription\Support\ExtendAction;

/**
 * La page d'une offre pour son propriétaire, ouverte par sa carte de « Mes offres » (décision 2026-12-05-page-offre),
 * sur le modèle de la page d'un partenaire : présentée comme le profil, sa photo, son titre et sa ligne de type, puis
 * « Informations », « Calendrier », « Réservations », « Messages », « Avis », « Abonnement », « Statistiques » ; le menu ⋮ « Voir », « Publier »
 * ou « Dépublier », « Supprimer » ; en bas « Prolonger l'abonnement » ou « Choisir un abonnement ». Servie comme un
 * sous-menu du profil : `offer.12`, ses « Informations » `offer.12.info` (une étape du formulaire par lien, décision
 * 2026-12-05-page-offre-etapes) et ses statistiques `offer.12.stats`.
 */
final class OfferSpaceMenu
{
    public const PREFIX = 'offer';

    /** Le lien WhatsApp qui partage l'offre : son titre et son lien d'ouverture dans l'app (décision 2026-12-11-partager-une-offre). */
    public static function shareLink(Offer $offer, string $locale): string
    {
        $text = __('offer::offer.space.share_text', [
            'title' => $offer->getTranslation('title', $locale),
            'app' => config('app.name'),
            'link' => AppLink::to('offers/'.$offer->getKey()),
        ], $locale);

        return 'https://wa.me/?text='.rawurlencode($text);
    }

    /** Le nom du sous-menu de la page de l'offre `$offer`. */
    public static function name(Offer|int|string $offer): string
    {
        return self::PREFIX.'.'.($offer instanceof Offer ? $offer->getKey() : $offer);
    }

    /**
     * « Annonce complète à 60 % » : le pourcentage des critères remplis, seul ; ce qui manque est dans « Informations », sous
     * chaque étape (« lien informations mettre juste le texte sur le pourcentage dans la 2eme ligne ») ; `null` quand tout
     * est rempli ou que le domaine n'a pas de critère (décision 2026-12-11-qualite-de-l-annonce).
     */
    public static function quality(Offer $offer, string $locale): ?string
    {
        $checks = collect(app(DomainRegistry::class)->require()->qualityChecks($offer, $locale));
        $missing = $checks->where('ok', false);
        if ($missing->isEmpty()) {
            return null;
        }
        $percent = (int) floor(100 * ($checks->count() - $missing->count()) / $checks->count());

        return (string) __('offer::offer.quality.title', ['percent' => $percent], $locale);
    }

    /**
     * Sous le titre d'une page ouverte depuis la page d'une offre (son lien : « Réservations »), dans la barre : le titre de
     * l'offre, pour savoir laquelle (« Appartement longue durée Akwa ») ; `null` sans offre ou sans titre. Sauf « Pack »
     * (décision 2026-12-15-page-offre-titres-des-pages).
     */
    public static function pageSubtitle(Offer|string|int|null $offer): ?string
    {
        $offer = $offer instanceof Offer ? $offer : (is_numeric($offer) ? Offer::query()->find((int) $offer) : null);
        $title = trim((string) $offer?->getTranslation('title', app()->getLocale()));

        return $title === '' ? null : $title;
    }

    /** Le chemin de l'app qui l'ouvre. */
    public static function link(Offer $offer): string
    {
        return AppScreen::page(self::name($offer));
    }

    /**
     * Son calendrier, ouvert sur le premier jour d'une demande en attente ; sinon aujourd'hui (décision
     * 2026-12-03-calendrier-prochain-jour-a-traiter).
     */
    public static function calendarLink(Offer $offer, int $pending): string
    {
        $link = '/offers/'.$offer->getKey().'/calendar';
        $day = $pending === 0 ? null : app(OfferCalendar::class)->nextDayToHandle($offer);

        return $day === null ? $link : $link.'?day='.$day;
    }

    /**
     * `12` : la page ; `12.info` : « Informations » ; `12.stats` : « Statistiques ». Un autre compte que son propriétaire, ou aucun domaine actif :
     * `null` (404), comme une offre qui n'existe pas.
     *
     * @return array<string, mixed>|null
     */
    public function resolve(User $user, string $rest): ?array
    {
        [$key, $page] = array_pad(explode('.', $rest, 2), 2, null);
        if (! ctype_digit((string) $key) || ! in_array($page, [null, 'info', 'stats', ...Offer::PROMOTION_TYPES], true) || app(DomainRegistry::class)->active() === null) {
            return null;
        }
        $offer = Offer::query()->with(['media', 'address'])->find((int) $key);
        if ($offer === null || Gate::forUser($user)->denies('update', $offer)) {
            return null;
        }

        return match ($page) {
            'info' => $this->information($user, $offer),
            'stats' => $this->statistics($offer),
            // Sa page « Abonnement » d'une mise en avant, comme celle d'un partenaire (décision
            // 2026-12-18-mise-en-avant-page-abonnement).
            Offer::FEATURED, Offer::BOOSTED => $this->promotionPage($user, $offer, (string) $page),
            default => $this->page($user, $offer),
        };
    }

    /** @return array<string, mixed> */
    private function page(User $user, Offer $offer): array
    {
        $locale = $user->preferredLocale();
        // Le titre saisi de l'offre en titre de la page ; dessous, la ligne du type (décision 2026-12-05-page-offre-titre).
        [$title, $line] = OfferCardTitle::of($offer, $locale);
        // Sans le pays, comme sur sa carte de « Mes offres ».
        $address = $offer->addressLine();
        $gate = Gate::forUser($user);
        $links = [];

        // « Informations » : sa page, une étape du formulaire par lien (décision 2026-12-05-page-offre-etapes). Incomplète,
        // en deuxième ligne : « Annonce complète à 60 % · <la première chose à faire> » (décision
        // 2026-12-11-qualite-de-l-annonce).
        $links[] = $this->entry('information', __('offer::offer.space.information'), ['ios' => 'info.circle', 'android' => 'info'], self::quality($offer, $locale) ?? __('offer::offer.space.information_description'), ['menu' => self::name($offer).'.info']);
        // « 2 en attente · 1 en cours » (décision 2026-12-12-en-attente-en-cours), en deuxième ligne de « Calendrier » et de
        // « Réservations » (décision 2026-12-12-calendrier-comme-reservations).
        $pending = $offer->bookings()->awaitingAnswer()->count();
        $ongoing = $offer->bookings()->ongoing()->count();
        $bookingsLine = implode(' · ', array_filter([
            $pending === 0 ? null : trans_choice('offer::offer.list.pending_short', $pending, ['count' => $pending]),
            $ongoing === 0 ? null : trans_choice('offer::offer.list.ongoing_short', $ongoing, ['count' => $ongoing]),
        ]));
        // Rien en attente ni en cours : la prochaine réservation acceptée, « Prochaine : 20 déc. » (« oui, pour les deux
        // liens ») ; aucune, pas de deuxième ligne.
        if ($bookingsLine === '') {
            $bookingsLine = $this->nextBookingLine($offer, $locale) ?? '';
        }
        // « Calendrier » : ouvert sur la première demande à traiter.
        $links[] = $this->entry('calendar', __('offer::booking.calendar.button'), ['ios' => 'calendar', 'android' => 'event'], $bookingsLine === '' ? null : $bookingsLine, ['link' => self::calendarLink($offer, $pending)]);
        // « Réservations » : la liste « Réservations reçues », limitée à cette offre par un filtre caché (décision
        // 2026-12-12-reservations-d-une-offre-liste-recues) ; en deuxième ligne, comme sur sa carte de « Mes offres » :
        // « 2 en attente · 1 en cours » (décision 2026-12-12-en-attente-en-cours).
        $links[] = $this->entry('bookings', __('offer::offer.space.bookings'), ['ios' => 'calendar.badge.clock', 'android' => 'event_available'], $bookingsLine === '' ? null : $bookingsLine, [
            'list' => OfferSpaceBookingListing::name(),
            'filter' => ['offer' => (string) $offer->getKey()],
        ]);
        // « Messages » : la liste « Messages », limitée à cette offre par son filtre caché, ni visible ni effaçable, qui fixe
        // « Concerne » ; en deuxième ligne, « 3 messages non lus », comme le titre de la liste (décision
        // 2026-12-12-messages-d-une-offre-liste-messages).
        $unreadMessages = $offer->unreadMessages($user);
        $links[] = $this->entry('messages', __('offer::offer.space.messages'), ['ios' => 'bubble.left.and.bubble.right', 'android' => 'forum'], $this->unreadLine($unreadMessages), [
            'list' => OfferSpaceConversationListing::name(),
            'filter' => ['offer' => (string) $offer->getKey(), ConversationListing::ABOUT => 'offers'],
        ]);
        // « Pack », avant « Avis » (« page offre, inverser position liens pack et avis ») ; (contrat 2026-12-14-acheter-un-pack) : dans un pack, son nom ; sinon « Dans aucun pack ». Un pack du compte a une place : « Choisir un pack », son pack actuel coché ; sinon « Tarifs » (« page offre
        // lien pack : si il y a au moins 1 pack avec de la place, proposer le formulaire […] si non choix depuis tarifs »).
        $extend = ExtendAction::record($offer, $gate->allows('extend', $offer));
        $pack = $offer->subscriptionPack;
        if ($pack !== null || $offer->canHoldPackPlace()) {
            // Dans un pack, son nom seul (« page offre lien pack mettre juste le nom du pack dans la 2eme ligne ») ; hors pack,
            // l'étape qui manque : « Choisir un pack » si un pack du compte a une place, sinon « Prendre un pack » (« renommer
            // "Dans aucun pack" par choisir/prendre un pack »).
            $packLine = $pack !== null ? $pack->displayLabel($locale) : (string) __($extend !== null ? 'subscription::subscription.pack.choose_title' : 'subscription::subscription.pack.buy');
            // Dans un pack, toujours « Choisir un pack », son pack coché, même sans autre pack avec une place (« si l'offre a
            // déjà un pack on affiche toujours choisir un pack même s'il n'y plus de place »).
            $choose = $extend ?? ($pack !== null && $gate->allows('extend', $offer) ? 'offer.'.$offer->getKey() : null);
            // Hors pack, sans pack qui ait une place : « Prendre un pack » dans un panneau, le pack pris et l'offre dedans
            // (décision 2026-12-16-prendre-un-pack-depuis-une-offre) ; sans formule à prendre, « Packs ».
            $take = $choose === null && $gate->allows('extend', $offer) && app(SubscriptionService::class)->plansToBuyFor($offer)->isNotEmpty() ? PackTakeForm::record($offer) : null;
            $target = match (true) {
                $choose !== null => ['form' => SubscriptionExtendForm::name(), 'record' => $choose, 'opens_in' => 'sheet'],
                $take !== null => ['form' => PackTakeForm::name(), 'record' => $take, 'opens_in' => 'sheet'],
                // Archivée ou désactivée, elle garde son pack sans pouvoir en changer : la page du pack, d'où la retirer.
                $pack !== null => ['menu' => PackSpaceMenu::name($pack)],
                default => ['list' => OfferSpacePricingListing::name(), 'filter' => ['offer' => (string) $offer->getKey()]],
            };
            $links[] = $this->entry('subscription', __('subscription::subscription.pack.page_title'), ['ios' => 'square.stack.3d.up', 'android' => 'layers'], $packLine, $target);
        }
        // Sa mise en avant, une ligne par type, juste après « Pack » (contrat 2026-12-18-mise-en-avant-par-packs).
        foreach (Offer::PROMOTION_TYPES as $type) {
            $promotion = $this->promotionEntry($offer, $type, $gate->allows('extend', $offer), $locale);
            if ($promotion !== null) {
                $links[] = $promotion;
            }
        }
        // « Avis » : en deuxième ligne,
        // le nombre d'avis qu'il peut donner, selon la règle des avis : une fois l'avis du membre donné (décision
        // 2026-12-07-avis-proprietaire-page-demande, contrat 2026-12-09-avis-sans-conversation).
        $toReview = count(app(ReviewsToGive::class)->asOwner($user, $offer));
        $links[] = $this->entry('reviews', __('offer::offer.space.reviews_link'), ['ios' => 'star', 'android' => 'star'], $toReview === 0 ? null : trans_choice('offer::guest_review.to_review', $toReview, ['count' => $toReview]), [
            // La liste « Avis clients », limitée à cette offre, ouverte sur « À donner » s'il y en a, sinon sur « Reçus », comme
            // depuis le profil (décision 2026-12-11-avis-d-une-offre-comme-la-liste).
            'list' => OfferSpaceReviewListing::name(),
            'filter' => [
                MyReviewsListing::ROLE => MyReviewsListing::ADVERTISER,
                MyReviewsListing::OFFER => (string) $offer->getKey(),
                MyReviewsListing::VIEW => $toReview === 0 ? MyReviewsListing::RECEIVED : MyReviewsListing::PENDING,
            ],
        ]);
        // « Statistiques » : ses vues, ses clics, ses favoris et sa note.
        $views = (int) $offer->views_count;
        $saves = $this->saves($offer);
        $links[] = $this->entry('statistics', __('offer::offer.space.statistics'), ['ios' => 'chart.bar', 'android' => 'bar_chart'], trans_choice('offer::offer.list.views', $views, ['count' => ShortCount::format($views)], $locale).' · '.trans_choice('offer::offer.list.saves', $saves, ['count' => ShortCount::format($saves)], $locale), ['menu' => self::name($offer).'.stats', 'opens_in' => 'sheet']);

        // « Supprimer » : un simple lien rouge, en bas, qui ouvre son formulaire dans un panneau, comme pour un pack (« lien
        // supprimer en rouge en bas faire la même chose pour supprimer une offre avec un formulaire ») ; plus dans le menu ⋮.
        // Toujours là : avec une réservation acceptée, le panneau dit pourquoi (contrat
        // 2026-12-23-supprimer-ou-archiver-une-annonce).
        if (! $offer->trashed()) {
            $links[] = ['key' => 'remove', 'label' => __('offer::offer.space.remove'), 'icon' => null, 'description' => null, 'form' => OfferDeleteForm::name(), 'record' => (string) $offer->getKey(), 'opens_in' => 'sheet', 'destructive' => true];
        }

        return [
            // Dans la barre, « Offre » ; son titre est dans l'en-tête, sous la photo (décision 2026-12-14-page-offre-titre).
            'title' => Str::ucfirst((string) __('offer::offer.singular')),
            'header' => [
                'image' => MediaUrl::onRequestHost($offer->photoUrl('list')),
                // Sans photo, sa place avec l'icône d'image manquante, comme la page d'un partenaire.
                'image_placeholder' => true,
                // En rectangle aux coins arrondis, comme la page d'une réservation (décision 2026-12-11-page-offre-photo-rectangle).
                'image_shape' => 'rounded',
                // Toutes ses photos, en carrousel et en galerie plein écran, comme sa fiche (décision
                // 2026-12-18-reserves-app-espaces-et-galerie) ; `image` reste pour une app plus ancienne.
                ...$offer->headerPhotos(),
                'title' => $title,
                // La ligne du type, puis son adresse sur sa ligne, comme sur sa fiche (décision
                // 2026-12-15-fiche-offre-adresse-sous-titre-compose) : le propriétaire la voit toujours.
                'subtitle' => implode("\n", array_filter([$line, $address])) ?: null,
                // Une ligne pour le type ; l'adresse, longue, peut en prendre deux.
                'subtitle_lines' => $address === null ? 1 : 3,
                // Ses pastilles, comme sur sa carte de « Mes offres » (décision 2026-12-05-deux-pastilles) : son statut,
                // « Brouillon », « Publiée », « Archivée » ; publiée, son affichage (« Affichée jusqu'au … », « Pas affichée »).
                // Son statut sur la photo, en haut à gauche (décision 2026-12-18-page-annonce-statut-sur-photo) ; dessous,
                // publiée, son affichage.
                'image_tag' => $offer->statusTag(),
                'tags' => array_values(array_filter([$offer->isPublishedForDisplay() ? $offer->displayTag($locale) : null])),
            ],
            'data' => $links,
            // En bas, « Choisir un pack » quand un de ses packs a une place (contrat 2026-12-14-acheter-un-pack).
            // Hors pack, toujours un bouton en bas, l'étape qui manque pour être affichée : « Choisir un pack » si un pack du
            // compte a une place, sinon « Prendre un pack », vers « Tarifs » (« faut-il garder le bouton choisir un pack »,
            // « oui, fais-le ») ; dans un pack, aucun : son lien « Pack » le propose.
            'footer' => match (true) {
                $pack !== null || ! $offer->canHoldPackPlace() => null,
                $extend !== null => ['label' => __('subscription::subscription.pack.choose_title'), 'form' => SubscriptionExtendForm::name(), 'record' => $extend],
                default => ['label' => __('subscription::subscription.pack.buy'), 'link' => '/lists/'.OfferPricingListing::name()],
            },
            // Le menu ⋮ : sa fiche comme la voient les visiteurs ; « Publier » un brouillon ou « Dépublier » sans
            // réservation acceptée (décision 2026-11-23-publier-depublier-menu) ; « Supprimer » est un lien rouge en bas de la page.
            'menu' => array_values(array_filter([
                ['key' => 'public', 'label' => __('offer::offer.space.public'), 'link' => '/offers/'.$offer->getKey()],
                // « Partager sur WhatsApp » : quand les autres peuvent ouvrir sa fiche ; son titre et le lien qui l'ouvre dans
                // l'app (décision 2026-12-11-partager-une-offre).
                $offer->isViewableByOthers() ? ['key' => 'share', 'label' => __('offer::offer.space.share'), 'link' => self::shareLink($offer, $locale)] : null,
                $gate->allows('publish', $offer) ? [
                    'key' => 'publish',
                    'label' => __('offer::offer.list.publish'),
                    ...Submission::toRoute('api.v1.offers.publish', SuccessAction::RELOAD, __('offer::offer.list.published').' '.__('offer::offer.no_payment_before_arrival'), parameters: ['offer' => $offer->getKey()])->toArray(),
                ] : null,
                ! $gate->allows('publish', $offer) && $gate->allows('unpublish', $offer) ? [
                    'key' => 'unpublish',
                    'label' => __('offer::offer.list.unpublish'),
                    // Avec des réservations en attente : elles seront refusées, à confirmer.
                    ...(($notice = $offer->pendingRefusalNotice()) === null ? [] : ['confirm' => __('offer::offer.list.unpublish_confirm', ['notice' => $notice])]),
                    ...Submission::toRoute('api.v1.offers.unpublish', SuccessAction::RELOAD, __('offer::offer.list.unpublished'), parameters: ['offer' => $offer->getKey()])->toArray(),
                ] : null,
                // « Exporter le calendrier » : ses réservations et jours bloqués en `.ics` (décision 2026-12-11-exporter-le-calendrier).
                ['key' => 'calendar_export', 'label' => __('offer::offer.space.calendar_export'), 'link' => OfferLinks::calendar($offer, $locale)],
                // « Dupliquer » : une copie en brouillon, de retour dans « Mes offres » (décision 2026-12-11-dupliquer-une-offre).
                $gate->allows('duplicate', $offer) ? [
                    'key' => 'duplicate',
                    'label' => __('offer::offer.space.duplicate'),
                    ...Submission::toRoute('api.v1.offers.duplicate', SuccessAction::BACK, __('offer::offer.space.duplicated'), parameters: ['offer' => $offer->getKey()])->toArray(),
                ] : null,
            ])),
        ];
    }

    /**
     * « Informations » : une étape du formulaire de l'offre par lien, dans l'ordre du formulaire, ses champs en deuxième
     * ligne ; chacun ouvre le formulaire sur cette étape seule, le reste gardé. Sans l'étape « Langue » : la langue de
     * saisie se choisit dans le formulaire entier.
     *
     * @return array<string, mixed>
     */
    private function information(User $user, Offer $offer): array
    {
        $form = (new OfferForm($user))->forRecord((string) $offer->getKey());
        $labels = collect($form->fields())->mapWithKeys(fn ($field): array => [$field->name => (string) ($field->getLabel() ?? '')]);
        $links = [];
        // Les étapes que l'offre affiche : pas « Règles » ni « Prix et disponibilité » pour une vente (décision
        // 2026-12-06-contrat-vente) ; le rang reste celui du formulaire entier.
        $values = app(DomainRegistry::class)->require()->detailValues($offer);
        $checks = collect(app(DomainRegistry::class)->require()->qualityChecks($offer, $user->preferredLocale()));
        foreach ($form->allSteps() as $index => $step) {
            if ($step->fields === [OfferForm::CONTENT_LOCALE] || ! $step->isVisibleFor($values)) {
                continue;
            }
            // En deuxième ligne : le nombre de photos ; la description des blocs d'informations ; sinon les champs de
            // l'étape (décision 2026-12-05-informations-etape-langue).
            $description = match ($step->fields) {
                ['photos'] => trans_choice('offer::offer.space.photos_count', $offer->getMedia(Offer::PHOTOS)->count(), ['count' => $offer->getMedia(Offer::PHOTOS)->count()]),
                ['informations'] => (string) __('offer::offer.informations.help'),
                default => implode(', ', array_values(array_unique(array_filter(array_map(fn (string $name): string => $labels[$name] ?? '', $step->fields))))),
            };
            // Ce qui manque à l'étape pour une annonce complète, à la place de ses champs ; après le nombre de photos
            // (décision 2026-12-11-qualite-de-l-annonce).
            $missing = $checks->whereIn('field', $step->fields)->where('ok', false)->pluck('missing')->implode(' · ');
            if ($missing !== '') {
                $description = $step->fields === ['photos'] ? $description.' · '.$missing : $missing;
            }
            // Sans icône : le titre de l'étape et sa ligne suffisent.
            $links[] = $this->entry('step-'.($index + 1), (string) $step->title, null, $description === '' ? null : $description, ['form' => OfferForm::name(), 'record' => OfferForm::record($offer, $index + 1)]);
        }

        // D'abord, la progression de l'annonce : la barre seule, le pourcentage écrit dedans, sans titre ni ligne (« ne pas
        // passer le titre et le sous titre de la progression ») ; ce qui manque est sous chaque étape.
        $done = $checks->where('ok', true)->count();
        $percent = $checks->isEmpty() ? 100 : (int) floor(100 * $done / $checks->count());

        return [
            'title' => __('offer::offer.space.information'),
            'subtitle' => self::pageSubtitle($offer),
            'header' => [
                // La barre : sa part remplie (0 à 1), et le pourcentage écrit dedans (« 60 % », au format de la langue) ;
                // verte une fois complète, couleur de l'app sinon.
                'progress' => [
                    'value' => $percent / 100,
                    'label' => (string) Number::percentage($percent, locale: $user->preferredLocale()),
                    'tone' => $done === $checks->count() ? 'success' : 'primary',
                ],
            ],
            'data' => $links,
        ];
    }

    /**
     * « Statistiques » : ses vues, ses clics, ses favoris et sa note, une ligne chacun.
     *
     * @return array<string, mixed>
     */
    private function statistics(Offer $offer): array
    {
        $stats = app(OfferStatistics::class);
        $locale = app()->getLocale();
        // Le total, puis les 30 derniers jours, sans les 7 (« je ne veux pas la statistique sur 7 jours », « oui, partout »,
        // décision 2026-12-20-statistiques-30-jours ; avant, décision 2026-12-11-statistiques-offre).
        $recent = fn (string $column, int $total): string => (string) __('offer::offer.stats.recent', [
            'total' => ShortCount::format($total, $locale),
            'month' => ShortCount::format($stats->last($offer, $column, 30), $locale),
        ]);
        $rows = [
            $this->row('views', __('offer::offer.space.views'), $recent('views', (int) $offer->views_count), ['ios' => 'eye', 'android' => 'visibility']),
            $this->row('clicks', __('offer::offer.space.clicks'), $recent('clicks', (int) $offer->clicks_count), ['ios' => 'hand.tap', 'android' => 'touch_app']),
            $this->row('saves', __('offer::offer.space.saves'), ShortCount::format($this->saves($offer), $locale), ['ios' => 'heart', 'android' => 'favorite']),
            // Ses vues dans le carrousel de sa région, sur 30 jours, en vedette ou non (« dans annonces, compter aussi les vues
            // dans le carrousel de la région », décision 2026-12-20-vues-carrousel-region).
            // « 12 apparitions · 5 vues · 1 clic » : tirée dans le carrousel, vue à l'écran, ouverte depuis là (décisions
            // 2026-12-20-apparitions-et-vues et 2026-12-20-clics-carrousel-region).
            $this->row('region_stats', __('offer::offer.stats.zone_region'), trans_choice('offer::offer.stats.drawn', $drawn = $stats->last($offer, 'region_appearances', 30), ['count' => ShortCount::format($drawn)]).' · '.trans_choice('offer::offer.stats.seen', $regionViews = $stats->last($offer, 'region_views', 30), ['count' => ShortCount::format($regionViews)]).' · '.trans_choice('offer::offer.stats.openings', $regionClicks = $stats->last($offer, 'region_clicks', 30), ['count' => ShortCount::format($regionClicks)]), ['ios' => 'rectangle.stack', 'android' => 'view_carousel']),
            // Les deux zones de mise en avant de l'accueil, sur 30 jours, quand elle y a eu un abonnement (« rajouter aussi
            // sur les statistiques mais le faire sur 30 jours seulement », décision 2026-12-20-statistiques-zones-mises-en-avant).
            ...$this->zoneRows($offer),
        ];
        // Les réservations reçues sur 30 jours, et pour combien d'ouvertures de la fiche.
        $bookings = $stats->bookingsSince($offer, 30);
        $opened = $stats->last($offer, 'clicks', 30);
        $rows[] = $this->row('conversion', __('offer::offer.stats.conversion'), trans_choice('offer::offer.stats.bookings', $bookings, ['count' => $bookings]).($opened === 0 ? '' : ' · '.__('offer::offer.stats.rate', ['percent' => Number::format(100 * $bookings / $opened, maxPrecision: 1, locale: $locale)])), ['ios' => 'arrow.right.circle', 'android' => 'trending_up']);
        // Un meublé : l'occupation et les revenus du mois.
        if (in_array(BookingTypeEnum::STAY, app(DomainRegistry::class)->require()->bookingTypes($offer), true)) {
            $month = $offer->localToday()->locale($locale);
            [$taken, $days] = $stats->occupancy($offer, $month);
            $rows[] = $this->row('occupancy', __('offer::offer.stats.occupancy', ['month' => $month->isoFormat('MMMM')]), __('offer::offer.stats.occupancy_value', ['percent' => (int) round(100 * $taken / $days), 'taken' => $taken, 'days' => $days]), ['ios' => 'bed.double', 'android' => 'hotel']);
            $rows[] = $this->row('revenue', __('offer::offer.stats.revenue', ['month' => $month->isoFormat('MMMM')]), $stats->revenue($offer, $month, $locale) ?? __('offer::offer.stats.no_revenue'), ['ios' => 'banknote', 'android' => 'payments']);
        }
        // Sa note, quand elle montre ses avis, comme sa carte (`showsReviews`).
        if ($offer->showsReviews()) {
            $rating = $offer->reviews_avg_rating === null
                ? (string) __('offer::offer.space.no_reviews')
                : number_format((float) $offer->reviews_avg_rating, 1, ',', ' ').' · '.trans_choice('offer::offer.space.reviews', (int) $offer->reviews_count, ['count' => ShortCount::format((int) $offer->reviews_count)]);
            $rows[] = $this->row('rating', __('offer::offer.space.rating'), $rating, ['ios' => 'star', 'android' => 'star']);
        }

        // Sous « Statistiques », le titre de l'offre, comme les pages ouvertes depuis la page d'une offre
        // (décision 2026-12-15-page-offre-titres-des-pages).
        return ['title' => __('offer::offer.space.statistics'), 'subtitle' => self::pageSubtitle($offer), 'data' => $rows];
    }

    /** Les membres qui l'ont gardée dans une liste nommée, chacun une fois (comme sa carte). */
    private function saves(Offer $offer): int
    {
        return (int) WishlistItem::query()
            ->join('wishlists', 'wishlists.id', '=', 'wishlist_items.wishlist_id')
            ->where('wishlists.kind', WishlistKindEnum::CUSTOM->value)
            ->where('wishlist_items.offer_id', $offer->getKey())
            ->distinct()
            ->count('wishlists.user_id');
    }

    /**
     * Une ligne qui montre sans ouvrir : son libellé, sa valeur en deuxième ligne.
     *
     * @param  array{ios: string, android: string}  $icon
     * @return array<string, mixed>
     */
    private function row(string $key, string $label, string $value, array $icon): array
    {
        return ['key' => $key, 'label' => $label, 'icon' => $icon, 'description' => $value, 'info' => true];
    }

    /**
     * « Prochaine : 20 déc. » : le début de sa prochaine réservation acceptée à venir (un séjour, une visite) ; l'année
     * seulement si ce n'est pas celle-ci ; aucune, `null`.
     */
    private function nextBookingLine(Offer $offer, string $locale): ?string
    {
        $start = 'date(case when check_out is not null and check_out < check_in then check_out else check_in end)';
        $next = $offer->bookings()->where('status', BookingStatusEnum::ACCEPTED)->inPeriod('upcoming')->orderByRaw($start)->first();
        if ($next === null) {
            return null;
        }
        $date = $next->check_out !== null && $next->check_out->lt($next->check_in) ? $next->check_out : $next->check_in;
        $day = $date->copy()->locale($locale);

        return (string) __('offer::offer.space.next_booking', ['date' => $day->year === $offer->localToday()->year ? $day->isoFormat('D MMM') : $day->isoFormat('ll')], $locale);
    }

    /** « 2 notifications non lues », ou rien. */
    private function unreadLine(int $unread): ?string
    {
        return $unread === 0 ? null : trans_choice('offer::booking.profile.unread_count', $unread, ['count' => $unread]);
    }

    /**
     * Un lien, comme ceux du profil : sa clé, son libellé, son icône, sa ligne grise, et ce qu'il ouvre.
     *
     * @param  array{ios: string, android: string}|null  $icon  `null` : sans icône
     * @param  array<string, mixed>  $target
     * @return array<string, mixed>
     */
    /**
     * La ligne d'une mise en avant (`offer_featured` : « À la une », `offer_boosted` : « En vedette dans la région »),
     * comme l'abonnement d'un partenaire (décision 2026-12-18-mise-en-avant-comme-abonnement-partenaire) : son pack à
     * elle, d'une place.
     * - Sa deuxième ligne : « À la une jusqu'au 13 janv. 2027 », « Paiement en attente », « Terminé le … » ; sans pack,
     *   « Mettre à la une ».
     * - Un achat à payer : son panneau « Paiement » (référence, comment payer) ; sinon, une formule proposée : ses formules
     *   dans un panneau, puis la confirmation ; sinon, à lire.
     * - Pas publiée et sans pack, ou sans formule à prendre et sans pack : aucune ligne.
     *
     * @return array<string, mixed>|null
     */
    private function promotionEntry(Offer $offer, string $type, bool $allowed, string $locale): ?array
    {
        $label = (string) __('subscription::subscription.promotion.'.$type.'.label');
        $icon = $type === Offer::FEATURED ? ['ios' => 'star.circle', 'android' => 'workspace_premium'] : ['ios' => 'arrow.up.circle', 'android' => 'trending_up'];
        $pack = $type === Offer::FEATURED ? $offer->featuredPack : $offer->boostedPack;
        if ($pack === null && $offer->status !== OfferStatusEnum::PUBLISHED) {
            return null;
        }
        $extend = $offer->status === OfferStatusEnum::PUBLISHED ? ExtendAction::record($offer, $allowed, $type) : null;
        if ($pack === null && $extend === null) {
            return null;
        }
        // Avec un abonnement, ses pastilles, comme le lien « Abonnement » d'un partenaire : « Expire le 14 janv. 2027 »,
        // « Expire dans 3 jours », « Expiré le … », « Paiement en attente » (« faire pareil pour à la une et en vedette dans
        // la région », décision 2026-12-20-mise-en-avant-ligne-expire).
        $line = $pack === null
            ? (string) __('subscription::subscription.promotion.'.$type.'.buy')
            : implode(' · ', array_column($pack->stateTags($locale), 'label'));
        // Sans abonnement encore : ses formules directement, dans un panneau, l'explication en tête (« pourquoi il y a 2
        // pages pour mettre à la une », décision 2026-12-19-mise-en-avant-directe) ; sinon sa page « Abonnement » (décision
        // 2026-12-18-mise-en-avant-page-abonnement).
        $target = $pack === null && $extend !== null
            ? ['form' => SubscriptionExtendForm::name(), 'record' => $extend, 'opens_in' => 'sheet']
            : ['menu' => self::name($offer).'.'.$type];

        return $this->entry($type, $label, $icon, $line, $target);
    }

    /**
     * La page « Abonnement » d'une mise en avant, comme celle d'un partenaire (décisions 2026-12-17-page-abonnement-partenaire
     * et 2026-12-18-mise-en-avant-page-abonnement) : ses pastilles (« Expire le … », « Paiement en attente ») ; sa période
     * (validé) ; « Paiement » et sa formule, qui ouvre son panneau ; le motif d'un refus ; « Messages », son fil ; en
     * bas, « Prolonger l'abonnement ». Sans abonnement encore : à quoi il sert, et « Mettre à la une » en bas.
     *
     * @return array<string, mixed>|null
     */
    private function promotionPage(User $user, Offer $offer, string $type): ?array
    {
        $locale = $user->preferredLocale();
        $pack = $type === Offer::FEATURED ? $offer->featuredPack : $offer->boostedPack;
        $allowed = Gate::forUser($user)->allows('extend', $offer);
        $extend = $offer->status === OfferStatusEnum::PUBLISHED ? ExtendAction::record($offer, $allowed, $type) : null;
        $sheet = fn (string $record): array => ['form' => SubscriptionExtendForm::name(), 'record' => $record, 'opens_in' => 'sheet'];
        $base = [
            'title' => (string) __('subscription::subscription.promotion.'.$type.'.label'),
            'subtitle' => $offer->subscriptionTitle($locale),
        ];
        if ($pack === null) {
            return [
                ...$base,
                'header' => ['tags' => []],
                // À quoi sert l'abonnement, en détail, sans icône (« bien expliquer dans le détail à quoi va servir cet
                // abonnement et enlever l'icône dans ce bloc », décision 2026-12-19-mise-en-avant-explication).
                'data' => [['key' => 'none', 'label' => (string) __('subscription::subscription.promotion.none'), 'description' => (string) __('subscription::subscription.promotion.'.$type.'.details'), 'info' => true]],
                'footer' => $extend === null ? null : ['label' => __('subscription::subscription.promotion.'.$type.'.buy'), ...$sheet($extend)],
            ];
        }
        $shown = $pack->pendingSubscription()
            ?? $pack->subscriptions()->where('status', SubscriptionStatusEnum::VALIDATED)->latest('processed_at')->latest('id')->first()
            ?? $pack->subscriptions()->latest('id')->first();
        $date = fn ($day): string => $day->copy()->locale($locale)->isoFormat('ll');
        $thread = $pack->conversationLinkFor(Conversation::TOPIC_SUBSCRIPTION, $user);
        $unread = $pack->conversationUnreadFor(Conversation::TOPIC_SUBSCRIPTION, $user);
        $refused = $shown?->status === SubscriptionStatusEnum::REFUSED;

        $rows = array_values(array_filter([
            $shown?->status === SubscriptionStatusEnum::VALIDATED && $pack->starts_at !== null && $pack->expires_at !== null
                ? $this->row('period', (string) __('subscription::subscription.plans.period'), (string) __('subscription::subscription.history.period', ['from' => $date($pack->starts_at), 'to' => $date($pack->expires_at)], $locale), ['ios' => 'calendar', 'android' => 'event'])
                : null,
            // « Paiement » : sa formule, « 1 mois · 10 000 FCFA », et son panneau (référence, statut, comment payer).
            $shown === null ? null : $this->entry('payment', (string) __('subscription::subscription.info.menu'), ['ios' => 'banknote', 'android' => 'payments'], $pack->infoLine($shown, $locale), $shown->amount > 0 ? ['form' => PackPaymentForm::name(), 'record' => (string) $pack->getKey(), 'opens_in' => 'sheet'] : ['info' => true]),
            $refused && trim((string) $shown->refusal_reason) !== ''
                ? $this->row('reason', (string) __('subscription::subscription.fields.refusal_reason'), (string) $shown->refusal_reason, ['ios' => 'exclamationmark.circle', 'android' => 'error'])
                : null,
            // « Messages » : son fil d'abonnement, ses non-lus en deuxième ligne.
            $thread === null ? null : $this->entry('messages', (string) __('subscription::subscription.pack.thread'), ['ios' => 'bubble.left.and.bubble.right', 'android' => 'forum'], $unread === 0 ? null : trans_choice('offer::booking.profile.unread_count', $unread, ['count' => $unread]), ['link' => $thread]),
            // Ses apparitions et ouvertures dans sa zone de l'accueil, sur 30 jours (« ajouter les statistiques sur ces 2 zones
            // à l'accueil », décision 2026-12-20-statistiques-zones-mises-en-avant).
            ...$this->zoneRows($offer, $type),
            // « Supprimer », en lien rouge, quand il ne court pas (décision 2026-12-18-supprimer-abonnement-partout).
            PackCancelExtensionForm::link($pack, $user),
            PackDeleteForm::link($pack, $user),
        ]));

        return [
            ...$base,
            'header' => ['tags' => [...$pack->stateTags($locale), ...($refused ? [['label' => $shown->status->label(), 'tone' => $shown->status->tone()]] : [])]],
            'data' => $rows,
            'footer' => $extend === null ? null : ['label' => __('subscription::subscription.promotion.extend'), ...$sheet($extend)],
        ];
    }

    /**
     * Ses apparitions et ouvertures dans les zones de mise en avant de l'accueil (le bloc « À la une », la tête du
     * carrousel de sa région), sur 30 jours : celle de `$type`, ou chacune où elle a un abonnement ou des chiffres (décisions
     * 2026-12-20-statistiques-zones-mises-en-avant et 2026-12-20-zones-sans-abonnement).
     *
     * @return list<array<string, mixed>>
     */
    private function zoneRows(Offer $offer, ?string $type = null): array
    {
        $stats = app(OfferStatistics::class);
        $zones = [Offer::FEATURED => [Offer::FEATURED_ZONE, $offer->featuredPack], Offer::BOOSTED => [Offer::BOOSTED_ZONE, $offer->boostedPack]];
        $rows = [];
        foreach ($zones as $promotion => [$zone, $pack]) {
            if ($type !== null && $type !== $promotion) {
                continue;
            }
            $views = $stats->last($offer, $zone.'_views', 30);
            $clicks = $stats->last($offer, $zone.'_clicks', 30);
            // Dans « Statistiques » : avec un abonnement, ou des vues et clics là sans abonnement (le bloc « À la une »
            // complété, décision 2026-12-20-zones-sans-abonnement).
            if ($type === null && $pack === null && $views + $clicks === 0) {
                continue;
            }
            $value = trans_choice('offer::offer.stats.appearances', $views, ['count' => ShortCount::format($views)]).' · '.trans_choice('offer::offer.stats.openings', $clicks, ['count' => ShortCount::format($clicks)]);
            $icon = $zone === Offer::FEATURED_ZONE ? ['ios' => 'star.circle', 'android' => 'workspace_premium'] : ['ios' => 'arrow.up.circle', 'android' => 'trending_up'];
            $rows[] = $this->row($zone.'_stats', (string) __('offer::offer.stats.zone_'.$zone), $value, $icon);
        }

        return $rows;
    }

    private function entry(string $key, string $label, ?array $icon, ?string $description, array $target): array
    {
        return ['key' => $key, 'label' => $label, 'icon' => $icon, 'description' => $description, ...$target];
    }
}
