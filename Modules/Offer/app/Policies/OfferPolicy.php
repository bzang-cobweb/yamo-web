<?php

namespace Modules\Offer\Policies;

use Filament\Facades\Filament;
use Illuminate\Auth\Access\Response;
use Modules\Auth\Enums\PermissionEnum;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\User;
use Modules\Auth\Policies\Concerns\HasBeforeAbility;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Models\ConversationMessage;
use Modules\Location\Support\CurrentCountry;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Enums\OfferStatusEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferQuestion;

/**
 * Offres (décision 2026-11-18-offres-et-domaines). Back-office : permissions
 * `offers.*`. App : un compte gère ses offres du pays courant ; celle d'un autre
 * compte ou d'un autre pays répond 404 ;
 * en créer une demande le rôle `member`, si le domaine actif le permet.
 */
class OfferPolicy
{
    use HasBeforeAbility { before as superAdminBefore; }

    /**
     * Le super administrateur a tous les droits, sauf sur les avis et les favoris :
     * leurs règles (offre publiée, pas la sienne) valent pour tout compte ; et sauf supprimer une annonce qui a une
     * réservation acceptée, ou l'effacer pour de bon : seule la tâche de nuit le fait (contrat
     * 2026-12-23-supprimer-ou-archiver-une-annonce).
     */
    public function before(User $user, string $ability): ?bool
    {
        return in_array($ability, ['review', 'favorite', 'book', 'message', 'report', 'delete', 'forceDelete', 'forceDeleteAny'], true) ? null : $this->superAdminBefore($user, $ability);
    }

    public function viewAny(User $user): bool
    {
        if (Filament::isServing()) {
            return $user->hasPermissionTo(PermissionEnum::VIEW_OFFERS);
        }

        return true;
    }

    public function view(User $user, Offer $offer): bool|Response
    {
        if (Filament::isServing()) {
            return $user->hasPermissionTo(PermissionEnum::VIEW_OFFERS);
        }

        return $this->owns($user, $offer);
    }

    /**
     * La fiche d'une offre (décisions 2026-11-18-fiche-offre et
     * 2026-11-19-contrat-paiement-visibilite-avis), visiteur compris : son auteur la
     * voit toujours ; les autres, si elle peut leur être ouverte (`Offer::isViewableByOthers()` : publiée, du pays
     * courant, auteur identifié), même hors de sa période d'affichage : elle ne se réserve pas alors (décision
     * 2026-12-03-offre-hors-periode-fiche). Sinon 404.
     */
    public function show(?User $user, Offer $offer): Response
    {
        if ($user !== null && (int) $offer->user_id === (int) $user->getKey()) {
            return Response::allow();
        }

        return $offer->isViewableByOthers() ? Response::allow() : Response::denyAsNotFound();
    }

    /**
     * Signaler une annonce (contrat 2026-12-21-signaler-une-annonce) : une annonce visible des autres, qui n'est pas la
     * sienne ; sinon 404 (pas de lien sur sa propre annonce, ni sur une annonce hors ligne).
     */
    public function report(User $user, Offer $offer): Response
    {
        if (! $offer->isVisibleToOthers() || (int) $offer->user_id === (int) $user->getKey()) {
            return Response::denyAsNotFound();
        }

        return Response::allow();
    }

    /**
     * Donner, modifier ou retirer son avis sur une offre (décision
     * 2026-11-19-contrat-avis-offres) : une offre visible des autres (sinon 404),
     * qui n'est pas la sienne (403).
     */
    public function review(User $user, Offer $offer): Response
    {
        if (! $offer->isVisibleToOthers()) {
            return Response::denyAsNotFound();
        }

        if ((int) $offer->user_id === (int) $user->getKey()) {
            return Response::deny(__('offer::review.own_offer'));
        }

        // Une offre à vendre ne reçoit pas d'avis (décision 2026-12-06-vente-arbitrages-audit).
        if (app(DomainRegistry::class)->require()->isSale($offer)) {
            return Response::deny(__('offer::review.not_for_sale'));
        }

        // Un séjour terminé à noter : son avis manque ou reste modifiable (décisions 2026-12-07-avis-sejours-seulement,
        // 2026-12-02-avis-modifiable-14-jours et 2026-12-07-avis-par-sejour).
        if ($offer->reviewableStay($user->getKey()) !== null) {
            return Response::allow();
        }

        // Des séjours, tous notés et figés : l'avis ne se modifie plus.
        $stayed = Booking::query()->where('offer_id', $offer->getKey())->where('user_id', $user->getKey())->where('type', BookingTypeEnum::STAY)->completed()->exists();

        return Response::deny(__($stayed ? 'offer::review.edit_expired' : 'offer::review.not_completed'));
    }

    /**
     * Retirer son avis (le plus récent) : possible même après le délai (décision 2026-12-02-avis-modifiable-14-jours), plus
     * une fois que le propriétaire a donné le sien sur ce séjour (décision 2026-12-08-avis-figes-une-fois-les-deux-donnes).
     */
    public function deleteReview(User $user, Offer $offer): Response
    {
        $review = $offer->reviews()->with('booking.givenGuestReview')->where('offer_reviews.user_id', $user->getKey())->latest('offer_reviews.updated_at')->latest('offer_reviews.id')->first();
        if ($review === null) {
            return Response::denyAsNotFound();
        }

        return $review->booking?->givenGuestReview === null ? Response::allow() : Response::deny(__('offer::review.locked'));
    }

    /**
     * Demander une réservation ou une visite (décision 2026-11-19-contrat-reservations) :
     * une offre visible des autres que le domaine laisse demander (sinon 404), qui
     * n'est pas la sienne (403).
     */
    public function book(User $user, Offer $offer): Response
    {
        $form = $this->openBookingForm($user, $offer);
        if ($form->denied()) {
            return $form;
        }

        return (int) $offer->user_id === (int) $user->getKey()
            ? Response::deny(__('offer::booking.own_offer'))
            : Response::allow();
    }

    /**
     * Ouvrir le formulaire de demande : une offre visible des autres qui reçoit des demandes (sinon 404), son
     * propriétaire compris, qui a le même bouton que les autres ; l'envoi, lui, lui est refusé (`book`, décision
     * 2026-12-06-demande-sur-sa-propre-offre).
     */
    public function openBookingForm(User $user, Offer $offer): Response
    {
        return ! $offer->isVisibleToOthers() || app(DomainRegistry::class)->require()->bookingTypes($offer) === []
            ? Response::denyAsNotFound()
            : Response::allow();
    }

    /**
     * Écrire un message au sujet d'une offre (décision 2026-11-26-messages-editeur) : une offre visible des autres
     * (sinon 404). Un membre écrit à l'éditeur (`$member` absent, ou lui-même) ; l'éditeur répond seulement à un membre
     * qui lui a déjà écrit au sujet de cette offre ; personne ne s'écrit à soi-même ni dans la discussion d'un autre
     * (403).
     */
    public function message(User $user, Offer $offer, ?User $member = null): Response
    {
        if (! $offer->isVisibleToOthers()) {
            return Response::denyAsNotFound();
        }

        $publisher = (int) $offer->user_id;
        if ((int) $user->getKey() !== $publisher) {
            if ($member !== null && (int) $member->getKey() !== (int) $user->getKey()) {
                return Response::deny(__('offer::message.not_yours'));
            }

            return Response::allow();
        }

        if ($member === null || (int) $member->getKey() === $publisher) {
            return Response::deny(__('offer::message.own_offer'));
        }

        // Le membre a écrit le premier, dans son échange sur cette offre (chantier 2026-12-08-conversations).
        $started = ConversationMessage::query()
            ->whereHas('conversation', fn ($conversation) => $conversation->where('topic', Conversation::TOPIC_QUESTION)
                ->where('subject_type', Conversation::typeOf(OfferQuestion::class))
                ->whereIn('subject_id', OfferQuestion::query()->select('id')->where('offer_id', $offer->getKey())->where('user_id', $member->getKey())))
            ->where('user_id', $member->getKey())
            ->exists();

        return $started ? Response::allow() : Response::deny(__('offer::message.not_started'));
    }

    /**
     * Mettre une offre en favori (décision 2026-11-19-contrat-vedette-favoris) : visible des autres, dans sa période
     * d'affichage (sinon 404) ; la sienne aussi (« on peut mettre en favoris ses propres annonces », décision
     * 2026-12-19-favoris-ses-propres-annonces).
     */
    public function favorite(User $user, Offer $offer): Response
    {
        return $offer->isVisibleToOthers() ? Response::allow() : Response::denyAsNotFound();
    }

    /**
     * La retirer de ses favoris : sa fiche s'ouvre pour les autres (sinon 404), même hors de sa période d'affichage
     * (décision 2026-12-03-offre-hors-periode-fiche) ; la sienne aussi (décision 2026-12-19-favoris-ses-propres-annonces).
     */
    public function unfavorite(User $user, Offer $offer): Response
    {
        return $offer->isViewableByOthers() ? Response::allow() : Response::denyAsNotFound();
    }

    public function create(User $user): bool
    {
        if (Filament::isServing()) {
            return $user->hasPermissionTo(PermissionEnum::CREATE_OFFERS);
        }

        CurrentCountry::require();

        // Seul un membre identifié ajoute une offre (décision 2026-11-29-offres-des-membres-identifies).
        if (! $user->isIdentified()) {
            return false;
        }

        return (bool) app(DomainRegistry::class)->active()?->membersCreateOffers() && $user->hasRole(RoleEnum::MEMBER);
    }

    public function update(User $user, Offer $offer): bool|Response
    {
        if (Filament::isServing()) {
            return $user->hasPermissionTo(PermissionEnum::UPDATE_OFFERS);
        }

        return $this->owns($user, $offer);
    }

    /**
     * Dupliquer son offre : la sienne, et le droit d'en ajouter une (décision 2026-12-11-dupliquer-une-offre) ; jamais
     * une annonce désactivée par l'équipe (contrat 2026-12-21-mesures-d-un-signalement).
     */
    public function duplicate(User $user, Offer $offer): bool
    {
        return ! $offer->isDeactivated() && $this->owns($user, $offer) && $this->create($user);
    }

    /** Publier son brouillon, depuis le menu de « Mes logements » (décision 2026-11-23-publier-depublier-menu). */
    public function publish(User $user, Offer $offer): Response
    {
        $owns = $this->owns($user, $offer);

        return $owns->denied() || $offer->status === OfferStatusEnum::DRAFT ? $owns : Response::deny();
    }

    /**
     * « Choisir un pack » pour son offre (contrat 2026-12-14-acheter-un-pack) : elle peut avoir une place dans un pack ;
     * déjà dans un pack, elle peut passer dans un autre (« page offre lien pack »).
     */
    public function extend(User $user, Offer $offer): Response
    {
        $owns = $this->owns($user, $offer);
        if ($owns->denied()) {
            return $owns;
        }

        // « Choisir un pack » (contrat 2026-12-14-acheter-un-pack) : publiée ou en brouillon (décision
        // 2026-12-14-brouillon-dans-un-pack), dans un pack ou non ; un pack se prolonge depuis sa page.
        return $offer->canHoldPackPlace() ? $owns : Response::deny();
    }

    /**
     * Repasser en brouillon son logement publié (décision 2026-11-23-publier-depublier-menu), sauf avec une réservation
     * acceptée, pas terminée (contrat 2026-12-23-supprimer-ou-archiver-une-annonce).
     */
    public function unpublish(User $user, Offer $offer): Response
    {
        $owns = $this->owns($user, $offer);
        if ($owns->denied()) {
            return $owns;
        }
        if ($offer->status !== OfferStatusEnum::PUBLISHED) {
            return Response::deny();
        }

        return $offer->hasAcceptedBookings() ? Response::deny(__('offer::offer.accepted_locked')) : Response::allow();
    }

    /**
     * La sienne, ou n'importe laquelle au back-office avec le droit ; jamais avec une réservation acceptée, pas terminée,
     * super administrateur compris : l'équipe a « Désactiver » (contrat 2026-12-23-supprimer-ou-archiver-une-annonce).
     */
    public function delete(User $user, Offer $offer): bool|Response
    {
        if ($this->superAdminBefore($user, 'delete') !== true) {
            if (Filament::isServing() && ! $user->hasPermissionTo(PermissionEnum::DELETE_OFFERS)) {
                return false;
            }
            if (! Filament::isServing() && ($owns = $this->owns($user, $offer))->denied()) {
                return $owns;
            }
        }

        return $offer->hasAcceptedBookings() ? Response::deny(__('offer::offer.accepted_locked')) : Response::allow();
    }

    public function deleteAny(User $user): bool
    {
        if (Filament::isServing()) {
            return $user->hasPermissionTo(PermissionEnum::DELETE_OFFERS);
        }

        return false;
    }

    public function restore(User $user, Offer $offer): bool
    {
        return Filament::isServing() && $user->hasPermissionTo(PermissionEnum::DELETE_OFFERS);
    }

    public function restoreAny(User $user): bool
    {
        return Filament::isServing() && $user->hasPermissionTo(PermissionEnum::DELETE_OFFERS);
    }

    public function forceDelete(User $user, Offer $offer): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    /**
     * La sienne, et dans le pays courant (décision 2026-11-18-espace-pays) ; sinon 404.
     */
    private function owns(User $user, Offer $offer): Response
    {
        return (int) $offer->user_id === (int) $user->getKey() && (int) $offer->country_id === (int) CurrentCountry::require()->getKey()
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
