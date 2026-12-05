<?php

namespace Modules\Offer\Support;

use App\Support\MediaUrl;
use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Submission;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Models\User;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Enums\WishlistKindEnum;
use Modules\Offer\Forms\OfferForm;
use Modules\Offer\Lists\OfferCardTitle;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\WishlistItem;
use Modules\Offer\Services\OfferCalendar;
use Modules\Subscription\Forms\SubscriptionExtendForm;
use Modules\Subscription\Support\ExtendAction;

/**
 * La page d'une offre pour son propriétaire, ouverte par sa carte de « Mes offres » (décision 2026-12-05-page-offre),
 * sur le modèle de la page d'un partenaire : présentée comme le profil, sa photo, son titre et sa ligne de type, puis
 * « Informations », « Calendrier », « Abonnement », « Statistiques » ; le menu ⋮ « Voir la page publique », « Publier »
 * ou « Dépublier », « Retirer » ; en bas « Prolonger l'abonnement » ou « Choisir un abonnement ». Servie comme un
 * sous-menu du profil : `offer.12`, et ses statistiques `offer.12.stats`.
 */
final class OfferSpaceMenu
{
    public const PREFIX = 'offer';

    /** Le nom du sous-menu de la page de l'offre `$offer`. */
    public static function name(Offer|int|string $offer): string
    {
        return self::PREFIX.'.'.($offer instanceof Offer ? $offer->getKey() : $offer);
    }

    /** Le chemin de l'app qui l'ouvre. */
    public static function link(Offer $offer): string
    {
        return '/profile/menu/'.self::name($offer);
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
     * `12` : la page ; `12.stats` : « Statistiques ». Un autre compte que son propriétaire, ou aucun domaine actif :
     * `null` (404), comme une offre qui n'existe pas.
     *
     * @return array<string, mixed>|null
     */
    public function resolve(User $user, string $rest): ?array
    {
        [$key, $page] = array_pad(explode('.', $rest, 2), 2, null);
        if (! ctype_digit((string) $key) || ! in_array($page, [null, 'stats'], true) || app(DomainRegistry::class)->active() === null) {
            return null;
        }
        $offer = Offer::query()->with(['media', 'address'])->find((int) $key);
        if ($offer === null || Gate::forUser($user)->denies('update', $offer)) {
            return null;
        }

        return $page === 'stats' ? $this->statistics($offer) : $this->page($user, $offer);
    }

    /** @return array<string, mixed> */
    private function page(User $user, Offer $offer): array
    {
        $locale = $user->preferredLocale();
        [$title, $line] = OfferCardTitle::composedFirst($offer, $locale);
        $gate = Gate::forUser($user);
        $links = [];

        // « Informations » : le formulaire de l'offre, entier (une étape par lien effacerait les autres valeurs).
        $links[] = $this->entry('information', __('offer::offer.space.information'), ['ios' => 'info.circle', 'android' => 'info'], __('offer::offer.space.information_description'), ['form' => OfferForm::name(), 'record' => (string) $offer->getKey()]);
        // « Calendrier » : ses demandes en attente en deuxième ligne, ouvert sur la première à traiter.
        $pending = $offer->bookings()->awaitingAnswer()->count();
        $links[] = $this->entry('calendar', __('offer::booking.calendar.button'), ['ios' => 'calendar', 'android' => 'event'], $pending === 0 ? null : trans_choice('offer::booking.profile.pending_count', $pending, ['count' => $pending]), ['link' => self::calendarLink($offer, $pending)]);
        // « Abonnement », publiée : le même lien que la page d'un partenaire, son affichage en deuxième ligne.
        $subscription = ExtendAction::pageTarget($offer, $user, $gate->allows('extend', $offer));
        if ($subscription !== null) {
            $links[] = $this->entry('subscription', __('subscription::subscription.history.menu'), ['ios' => 'creditcard', 'android' => 'credit_card'], $offer->displayTag($locale)['label'], $subscription);
        }
        // « Statistiques » : ses vues, ses clics, ses favoris et sa note.
        $views = (int) $offer->views_count;
        $saves = $this->saves($offer);
        $links[] = $this->entry('statistics', __('offer::offer.space.statistics'), ['ios' => 'chart.bar', 'android' => 'bar_chart'], trans_choice('offer::offer.list.views', $views, ['count' => $views], $locale).' · '.trans_choice('offer::offer.list.saves', $saves, ['count' => $saves], $locale), ['menu' => self::name($offer).'.stats']);

        $extend = ExtendAction::record($offer, $gate->allows('extend', $offer));

        return [
            'title' => $title,
            'header' => [
                'image' => MediaUrl::onRequestHost($offer->photoUrl('list')),
                // Sans photo, sa place avec l'icône d'image manquante, comme la page d'un partenaire.
                'image_placeholder' => true,
                'title' => $title,
                'subtitle' => $line,
                'subtitle_lines' => 1,
            ],
            'data' => $links,
            // En bas, « Prolonger l'abonnement » quand c'est proposé ; jamais affichée encore, « Choisir un abonnement ».
            'footer' => $extend === null ? null : [
                'label' => $offer->expires_at === null ? __('offer::offer.space.choose') : __('offer::offer.space.extend'),
                'form' => SubscriptionExtendForm::name(),
                'record' => $extend,
            ],
            // Le menu ⋮ : sa fiche comme la voient les visiteurs ; « Publier » un brouillon ou « Dépublier » sans demande en
            // cours (décision 2026-11-23-publier-depublier-menu) ; « Supprimer », sans demande en cours, en rouge, après
            // confirmation, puis retour à « Mes offres ».
            'menu' => array_values(array_filter([
                ['key' => 'public', 'label' => __('offer::offer.space.public'), 'link' => '/offers/'.$offer->getKey()],
                $gate->allows('publish', $offer) ? [
                    'key' => 'publish',
                    'label' => __('offer::offer.list.publish'),
                    ...Submission::toRoute('api.v1.offers.publish', SuccessAction::RELOAD, __('offer::offer.list.published'), parameters: ['offer' => $offer->getKey()])->toArray(),
                ] : null,
                ! $gate->allows('publish', $offer) && $gate->allows('unpublish', $offer) ? [
                    'key' => 'unpublish',
                    'label' => __('offer::offer.list.unpublish'),
                    ...Submission::toRoute('api.v1.offers.unpublish', SuccessAction::RELOAD, __('offer::offer.list.unpublished'), parameters: ['offer' => $offer->getKey()])->toArray(),
                ] : null,
                $gate->allows('delete', $offer) ? [
                    'key' => 'remove',
                    // « Retirer », le mot des offres, comme sa confirmation « Retirer cette offre ? ».
                    'label' => __('offer::offer.list.remove'),
                    'confirm' => __('offer::offer.list.confirm'),
                    ...Submission::toRoute('api.v1.offers.destroy', SuccessAction::BACK, __('offer::offer.list.removed'), destructive: true, parameters: ['offer' => $offer->getKey()])->toArray(),
                ] : null,
            ])),
        ];
    }

    /**
     * « Statistiques » : ses vues, ses clics, ses favoris et sa note, une ligne chacun.
     *
     * @return array<string, mixed>
     */
    private function statistics(Offer $offer): array
    {
        $rows = [
            $this->row('views', __('offer::offer.space.views'), (string) (int) $offer->views_count, ['ios' => 'eye', 'android' => 'visibility']),
            $this->row('clicks', __('offer::offer.space.clicks'), (string) (int) $offer->clicks_count, ['ios' => 'hand.tap', 'android' => 'touch_app']),
            $this->row('saves', __('offer::offer.space.saves'), (string) $this->saves($offer), ['ios' => 'heart', 'android' => 'favorite']),
        ];
        // Sa note, quand elle montre ses avis, comme sa carte (`showsReviews`).
        if ($offer->showsReviews()) {
            $rating = $offer->reviews_avg_rating === null
                ? (string) __('offer::offer.space.no_reviews')
                : number_format((float) $offer->reviews_avg_rating, 1, ',', ' ').' · '.trans_choice('offer::offer.space.reviews', (int) $offer->reviews_count, ['count' => (int) $offer->reviews_count]);
            $rows[] = $this->row('rating', __('offer::offer.space.rating'), $rating, ['ios' => 'star', 'android' => 'star']);
        }

        return ['title' => __('offer::offer.space.statistics'), 'data' => $rows];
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
     * Un lien, comme ceux du profil : sa clé, son libellé, son icône, sa ligne grise, et ce qu'il ouvre.
     *
     * @param  array{ios: string, android: string}  $icon
     * @param  array<string, mixed>  $target
     * @return array<string, mixed>
     */
    private function entry(string $key, string $label, array $icon, ?string $description, array $target): array
    {
        return ['key' => $key, 'label' => $label, 'icon' => $icon, 'description' => $description, ...$target];
    }
}
