<?php

namespace Modules\Offer\Support;

use Illuminate\Support\Facades\Gate;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Offer\Lists\OfferPackListing;
use Modules\Subscription\Forms\PackDeleteForm;
use Modules\Subscription\Forms\PackPaymentForm;
use Modules\Subscription\Forms\PackRenameForm;
use Modules\Subscription\Forms\SubscriptionExtendForm;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Support\ExtendAction;

/**
 * La page d'un pack, comme la page d'une offre (« page pack faire une page comme page d'une offre avec les liens dans la
 * zone de contenu ») : `/profile/menu/pack.{id}`. En tête, son nom, sa taille et son prix, sa pastille ; puis « Nom »
 * (renommer), « Paiement » (son abonnement à payer et les indications), « Offres » (la liste de ses offres) et
 * « Messages » (sa conversation avec l'équipe, ses non lus en deuxième ligne), « Supprimer » (pas en cours). Pas de
 * bouton en bas ; le menu ⋮ : « Prolonger ce pack ». Son détenteur seul ; un autre compte : `null` (404).
 */
final class PackSpaceMenu
{
    public const PREFIX = 'pack';

    /** Le lien de la page de `$pack` dans l'app. */
    public static function link(SubscriptionPack $pack): string
    {
        return '/profile/menu/'.self::name($pack);
    }

    /** Son nom de sous-menu : `pack.12`. */
    public static function name(SubscriptionPack $pack): string
    {
        return self::PREFIX.'.'.$pack->getKey();
    }

    /** @return array<string, mixed>|null */
    public function resolve(User $user, string $rest): ?array
    {
        if (! ctype_digit($rest)) {
            return null;
        }
        $pack = SubscriptionPack::query()->find((int) $rest);
        if ($pack === null || Gate::forUser($user)->denies('manage', $pack)) {
            return null;
        }

        return $this->page($user, $pack);
    }

    /** @return array<string, mixed> */
    private function page(User $user, SubscriptionPack $pack): array
    {
        $locale = $user->preferredLocale();
        $gate = Gate::forUser($user);
        $tag = $pack->statusTag($locale);
        $thread = $pack->conversationLinkFor(Conversation::TOPIC_SUBSCRIPTION, $user);
        $unread = $pack->conversationUnreadFor(Conversation::TOPIC_SUBSCRIPTION, $user);
        $extend = ExtendAction::record($pack, $gate->allows('extend', $pack));

        $links = array_values(array_filter([
            // « Nom » : le renommer, dans un panneau à la hauteur de son contenu (décision 2026-12-15-nom-du-pack, « les
            // panels renommer le pack et paiement s'ouvrent avec une hauteur adaptée »), comme « Paiement ».
            $this->entry('name', (string) __('subscription::subscription.pack.name_label'), ['ios' => 'pencil', 'android' => 'edit'], $pack->name, ['form' => PackRenameForm::name(), 'record' => (string) $pack->getKey(), 'opens_in' => 'sheet']),
            // « Paiement » : son abonnement à payer (sinon le dernier), sa référence et les indications de paiement.
            $pack->subscriptions()->exists() ? $this->entry('payment', (string) __('subscription::subscription.info.menu'), ['ios' => 'creditcard', 'android' => 'payments'], $pack->priceLabel($locale), ['form' => PackPaymentForm::name(), 'record' => (string) $pack->getKey(), 'opens_in' => 'sheet']) : null,
            // « Offres » : la liste de ses offres, sa page jusqu'ici (décision 2026-12-14-page-pack-liste).
            $this->entry('offers', (string) __('subscription::subscription.pack.offers_link'), ['ios' => 'square.stack.3d.up', 'android' => 'layers'], $pack->occupiedLabel($locale), ['list' => OfferPackListing::name(), 'filter' => [OfferPackListing::PACK => (string) $pack->getKey()]]),
            // « Messages » : sa conversation avec l'équipe ; « 2 messages non lus » en deuxième ligne.
            $thread === null ? null : $this->entry('messages', (string) __('subscription::subscription.pack.thread'), ['ios' => 'bubble.left.and.bubble.right', 'android' => 'forum'], $unread === 0 ? null : trans_choice('offer::booking.profile.unread_count', $unread, ['count' => $unread]), ['link' => $thread]),
            // « Supprimer » : pas en cours, son formulaire dans un panneau à la hauteur de son contenu, puis retour à « Mes
            // packs » (décision 2026-12-14-supprimer-un-pack, « ajouter un lien supprimer dans page pack », « formulaires
            // s'ouvrent sur panel avec hauteur adaptée »).
            // Un simple lien rouge, sous les autres (« lien supprimer simple lien en rouge dans page pack »).
            $gate->allows('delete', $pack) ? $this->entry('remove', (string) __('subscription::subscription.pack.menu_delete'), null, null, ['form' => PackDeleteForm::name(), 'record' => (string) $pack->getKey(), 'opens_in' => 'sheet', 'destructive' => true]) : null,
        ]));

        return [
            'title' => (string) __('subscription::subscription.pack.page_title'),
            'header' => [
                'title' => $pack->displayLabel($locale),
                // « Pack 10 offres · 2 000 FCFA / mois ».
                'subtitle' => $pack->summaryLine($locale),
                'subtitle_lines' => 1,
                'tags' => [['label' => $tag['label'], 'tone' => $tag['tone']]],
            ],
            'data' => $links,
            // Pas de bouton en bas : « Ajouter des offres » est sur « Offres » (« déplacer le bouton ajouter des offres dans
            // pack -> offres ») ; « Prolonger ce pack » est dans le menu ⋮.
            'footer' => null,
            'menu' => array_values(array_filter([
                $extend === null ? null : ['key' => 'extend', 'label' => (string) __('subscription::subscription.pack.extend'), 'link' => '/profile/'.SubscriptionExtendForm::name().'?record='.$extend],
                // « Supprimer » est un lien du contenu.
            ])),
        ];
    }

    /**
     * @param  array{ios: string, android: string}|null  $icon
     * @param  array<string, mixed>  $target
     * @return array<string, mixed>
     */
    private function entry(string $key, string $label, ?array $icon, ?string $description, array $target): array
    {
        return ['key' => $key, 'label' => $label, 'icon' => $icon, 'description' => $description, ...$target];
    }
}
