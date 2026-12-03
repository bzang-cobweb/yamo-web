<?php

namespace Modules\Subscription\Contracts;

use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Modules\Auth\Models\User;
use Modules\Subscription\Models\Subscription;

/**
 * Ce qui s'abonne (décision 2026-12-03-abonnements) : une offre, un partenaire. Il a une période d'affichage
 * (`HasDisplayPeriod`) que valider un abonnement prolonge, un prix réglé au back-office, et des comptes à prévenir.
 * Le module Subscription ne connaît ni les offres ni les partenaires.
 */
interface Subscribable
{
    /** @return MorphMany<Subscription, covariant \Illuminate\Database\Eloquent\Model> */
    public function subscriptions(): MorphMany;

    /** Son abonnement en attente de paiement, s'il en a un. */
    public function pendingSubscription(): ?Subscription;

    /** Peut-il être prolongé maintenant (publié, période dans ses derniers jours, finie ou sans dates) ? */
    public function canExtendDisplay(): bool;

    /** Sa nouvelle date de fin, une fois prolongé. */
    public function extendedDisplayEnd(): Carbon;

    /** Le prolonge, et l'enregistre. */
    public function extendDisplay(): void;

    /** La durée achetée par un abonnement, en jours (le réglage de la page Application). */
    public static function displayDays(): int;

    /** Le prix d'un abonnement, dans sa devise ; 0 : gratuit, validé tout de suite (le réglage de la page Application). */
    public static function subscriptionPrice(): int;

    /** La devise de son pays (« XAF »), ou `null`. */
    public function subscriptionCurrency(): ?string;

    /** Son nom, dans la langue `$locale` (« Studio meublé à Akwa »). */
    public function subscriptionTitle(string $locale): string;

    /**
     * Les comptes prévenus de ses abonnements : l'auteur d'une offre, les administrateurs d'un partenaire.
     *
     * @return Collection<int, User>
     */
    public function subscriptionOwners(): Collection;

    /** L'écran de l'app où il se gère (« /profile/lists/offer.mine »), ouvert depuis une notification. */
    public function subscriptionLink(): string;
}
