<?php

namespace Modules\Subscription\Contracts;

use Illuminate\Database\Eloquent\Relations\HasOneOrMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Modules\Auth\Models\User;
use Modules\Subscription\Models\UserSubscription;

/**
 * Ce qui s'abonne (décisions 2026-12-03-abonnements et 2026-12-04-formules-abonnement) : une offre, un partenaire. Il a
 * une période d'affichage (`HasDisplayPeriod`) que valider un abonnement prolonge de la durée de sa formule, un pays
 * (celui des formules proposées), et des comptes à prévenir. Son type est déclaré dans `SubscribableTypes`.
 * Le module UserSubscription ne connaît ni les offres ni les partenaires.
 */
interface Subscribable
{
    /**
     * Les siens, ou ceux de son pack quand il en a un à lui (`OwnsPack`, un partenaire).
     *
     * @return HasOneOrMany<UserSubscription, covariant \Illuminate\Database\Eloquent\Model, mixed>
     */
    public function subscriptions(): HasOneOrMany;

    /** Son abonnement en attente de paiement, s'il en a un. */
    public function pendingSubscription(): ?UserSubscription;

    /** Est-il publié (une offre publiée, un partenaire validé) ? Sinon, pas d'abonnement (décision 2026-12-04-abonnement-si-publie). */
    public function isPublishedForDisplay(): bool;

    /** Peut-il être prolongé maintenant (publié, période dans ses derniers jours, finie ou sans dates) ? */
    public function canExtendDisplay(): bool;

    /** Aucun abonnement encore, quel que soit son statut (décision 2026-12-05-premier-abonnement-a-tout-moment). */
    public function hasNoSubscriptionYet(): bool;

    /** Sa nouvelle date de fin, une fois prolongé de `$months` mois. */
    public function extendedDisplayEnd(int $months): Carbon;

    /** Sa fin d'affichage avec sa date (« En ligne jusqu'au 4 déc. 2026 ») ; hors de sa période, `null`. */
    public function displayUntilDateLabel(?string $locale = null): ?string;

    /** Le prolonge de `$months` mois, et l'enregistre. */
    public function extendDisplay(int $months): void;

    /** Son nom, dans la langue `$locale` (« Studio meublé à Akwa »). */
    public function subscriptionTitle(string $locale): string;

    /**
     * Le libellé de la pastille de sa carte (« Publiée jusqu'au 4 déc. 2026 », « En ligne, expire dans 4 jours »,
     * « Expirée le 2 déc. 2026 »), en note de la page « Abonnement » (décision 2026-12-04-page-abonnement-note-statut).
     */
    public function subscriptionStatusLabel(string $locale): string;

    /**
     * La pastille d'affichage de sa carte, libellé et ton (« Affiché jusqu'au 8 déc. 2027 », en vert), en tête de son fil
     * d'abonnement une fois l'abonnement validé (décision 2026-12-05-fil-abonnement-statut-carte).
     *
     * @return array{label: string, tone: string}
     */
    public function subscriptionDisplayTag(string $locale): array;

    /**
     * Sous son nom, en tête de la page « Abonnement » : l'adresse d'une offre (« Rue Njo-Njo, 00237 Douala », décision
     * 2026-12-04-page-abonnement-adresse) ; `null` : aucune.
     */
    public function subscriptionLocation(string $locale): ?string;

    /**
     * Sous son nom, en tête du formulaire « Prolonger » : le titre composé d'une offre (« Location meublée · Studio ·
     * Douala », décision 2026-12-04-page-abonnement-sous-titre) ; `null` : aucun.
     */
    public function subscriptionSubtitle(string $locale): ?string;

    /**
     * Les comptes prévenus de ses abonnements : l'auteur d'une offre, les administrateurs d'un partenaire.
     *
     * @return Collection<int, User>
     */
    public function subscriptionOwners(): Collection;

    /**
     * Les comptes qui lisent ses abonnements et y écrivent à l'équipe, sans forcément les gérer : ceux qui les gèrent, et les
     * simples membres d'un partenaire (contrat 2026-12-23-ce-que-peut-un-membre-d-un-partenaire).
     *
     * @return Collection<int, User>
     */
    public function subscriptionReaders(): Collection;

    /** Le rôle de `$user` à côté de son nom, au back-office (« Administrateur », « Membre ») ; sans rôles, `null`. */
    public function subscriptionRoleLabel(User $user): ?string;

    /**
     * Ce que ses notifications d'abonnement portent pour être trouvées avec ses autres notifications : `offer_id` pour une
     * offre (l'onglet Notifications de « Mes offres », décision 2026-12-04-abonnements-dans-mes-offres).
     *
     * @return array<string, int>
     */
    public function subscriptionNotificationData(): array;

    /**
     * Les identifiants de ceux que gère le compte `$user` (ses offres, les partenaires qu'il administre) : il lit leur fil
     * d'abonnement (décision 2026-12-04-fil-abonnement-partenaire-a-part).
     *
     * @return list<int|string>
     */
    public static function subscriptionKeysOf(User $user): array;

    /** Ses deux lettres dans la référence d'un abonnement : « OF » une offre, « PA » un partenaire (décision 2026-12-12-references). */
    public static function subscriptionReferenceCode(): string;

    /** L'écran de l'app où il se gère (« /lists/offer.mine »), ouvert depuis une notification. */
    public function subscriptionLink(): string;
}
