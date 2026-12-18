<?php

namespace Modules\Offer\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Support\Facades\Gate;
use Modules\Offer\Lists\OfferCardTitle;
use Modules\Offer\Models\Offer;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Support\SubscribableTypes;

/**
 * « Retirer du pack » une offre, depuis la croix de sa carte dans « Offres » d'un pack, dans un panneau à la hauteur de
 * son contenu, comme « Supprimer l'offre » (« faire un formulaire pour retirer une offre du pack ») : `?record={pack}.{offre}` ;
 * l'offre en tête, ce que le retrait change, puis « Retirer du pack » en rouge, envoyé à
 * `DELETE /api/v1/subscription-packs/{pack}/offers/{offer}`. Le détenteur du pack seul ; une offre hors de ce pack : 404.
 */
final class PackRemoveOfferForm extends Form
{
    private ?SubscriptionPack $pack = null;

    private ?Offer $offer = null;

    public static function name(): string
    {
        return 'subscription.pack.remove_offer';
    }

    /** L'enregistrement du formulaire : `{pack}.{offre}` ; `$pack`, ce pack (une mise en avant), sinon son pack de publication. */
    public static function record(Offer $offer, ?SubscriptionPack $pack = null): string
    {
        return ($pack?->getKey() ?? $offer->subscription_pack_id).'.'.$offer->getKey();
    }

    public function forRecord(string $key): static
    {
        [$packId, $offerId] = array_pad(explode('.', $key, 2), 2, '');
        abort_unless(ctype_digit($packId) && ctype_digit($offerId), 404);
        $pack = SubscriptionPack::query()->find((int) $packId) ?? abort(404);
        Gate::forUser($this->user)->authorize('manage', $pack);
        $offer = Offer::query()->whereKey((int) $offerId)->where(app(SubscribableTypes::class)->column($pack->type), $pack->getKey())->first() ?? abort(404);
        $this->pack = $pack;
        $this->offer = $offer;

        return $this;
    }

    public function fields(): array
    {
        return [];
    }

    /** Dans la barre du panneau : « Retirer du pack ». */
    public function navigationTitle(): string
    {
        return (string) __('subscription::subscription.pack.remove_one');
    }

    /** Le nom du pack sous la barre (décision 2026-12-18-pack-ajouter-retirer-sous-titre). */
    public function navigationSubtitle(): ?string
    {
        return $this->pack?->displayLabel();
    }

    /** Le titre du formulaire : celui de l'offre. */
    public function title(): ?string
    {
        return $this->offer === null ? null : OfferCardTitle::of($this->offer, app()->getLocale())[0];
    }

    /** Sous le titre, son titre composé puis son adresse, comme « Supprimer l'offre ». */
    public function subtitle(): ?string
    {
        if ($this->offer === null) {
            return null;
        }
        $lines = array_filter([OfferCardTitle::of($this->offer, app()->getLocale())[1] ?? null, $this->offer->addressLine()]);

        return $lines === [] ? null : implode("\n", $lines);
    }

    /** Ce que le retrait change : sa place se libère, elle n'est plus affichée tant qu'elle n'entre pas dans un pack. */
    public function description(): ?string
    {
        return $this->pack === null ? null : (string) __('subscription::subscription.pack.remove_text', ['pack' => $this->pack->displayLabel(app()->getLocale())]);
    }

    public function fitsContent(): bool
    {
        return true;
    }

    public function submitLabel(): string
    {
        return (string) __('subscription::subscription.pack.remove_one');
    }

    public function submission(): ?Submission
    {
        return $this->offer === null || $this->pack === null
            ? null
            : Submission::toRoute('api.v1.subscription-packs.offers.destroy', SuccessAction::BACK, (string) __('subscription::subscription.pack.removed'), true, ['pack' => $this->pack->getKey(), 'offer' => $this->offer->getKey()]);
    }
}
