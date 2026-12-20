<?php

namespace Modules\Offer\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Models\User;
use Modules\Location\Support\CurrentCountry;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Enums\OfferStatusEnum;
use Modules\Offer\Forms\OfferForm;
use Modules\Offer\Http\Requests\OfferRequest;
use Modules\Offer\Http\Resources\OfferDetailResource;
use Modules\Offer\Models\Offer;
use Modules\Offer\Services\OfferCounterService;
use Modules\Offer\Services\OfferPhotoService;
use Modules\Offer\Services\OfferService;
use Modules\Subscription\Forms\SubscriptionConfirmationForm;
use Modules\Subscription\Forms\SubscriptionExtendForm;
use Modules\Subscription\Services\SubscriptionService;

/**
 * Les offres du compte dans le pays courant, selon le domaine actif (décisions
 * 2026-11-18-offres-et-domaines et 2026-11-18-espace-pays). Celle d'un autre
 * compte ou d'un autre pays répond 404. Les
 * réponses sont vides : l'app recharge la liste.
 */
class OfferController
{
    /**
     * La fiche ouverte, par n'importe quel lien : un clic de plus, sauf pour son propriétaire (décisions
     * 2026-11-25-compteurs-offres et 2026-11-25-clic-a-l-ouverture). 404 si l'offre n'est pas visible des autres.
     */
    public function click(Request $request, Offer $offer, OfferCounterService $offerCounterService): Response
    {
        // Ouverte depuis une zone de mise en avant de l'accueil (`from`, servi dans le lien de sa carte) : comptée aussi là.
        $zone = $request->input('from');
        abort_unless($offerCounterService->click($offer, $request->user('sanctum'), in_array($zone, [Offer::FEATURED_ZONE, Offer::BOOSTED_ZONE, Offer::REGION_ZONE], true) ? $zone : null), 404);

        return response()->noContent();
    }

    /**
     * Des cartes apparues à l'écran (`zone` : un carrousel d'une région, « À la une », la recherche ; `ids`) : une vue
     * chacune, sauf pour son propriétaire (décision 2026-12-20-vues-reelles). Sans connexion possible.
     *
     * @unauthenticated
     */
    public function views(Request $request, OfferCounterService $offerCounterService): Response
    {
        $data = $request->validate([
            'zone' => ['required', 'string', 'in:'.implode(',', OfferCounterService::SEEN_ZONES)],
            'ids' => ['required', 'array', 'max:'.OfferCounterService::SEEN_MAX],
            'ids.*' => ['integer'],
        ]);
        $offerCounterService->seen($data['ids'], $request->user('sanctum'), $data['zone']);

        return response()->noContent();
    }

    /**
     * La fiche d'une offre, ouverte sans connexion : publiée et du pays courant ;
     * le propriétaire connecté voit aussi la sienne en brouillon ou archivée.
     * Toute autre offre répond 404.
     *
     * @unauthenticated
     */
    public function show(Request $request, Offer $offer): OfferDetailResource
    {
        // Compte facultatif (jeton Sanctum s'il y en a un) : la route n'exige pas de connexion.
        Gate::forUser($request->user('sanctum'))->authorize('show', $offer);

        return new OfferDetailResource($offer->load(['offerAddress', 'address.country', 'category.parent', 'media', 'informations', 'user']));
    }

    /**
     * Ajouter une offre : champs communs et attributs du domaine.
     */
    public function store(OfferRequest $request, OfferService $offerService, OfferPhotoService $offerPhotoService, DomainRegistry $domains): Response
    {
        /** @var User $user */
        $user = $request->user();
        // L'offre et ses photos ensemble (décision 2026-11-19-contrat-champ-upload-photos).
        DB::transaction(function () use ($request, $offerService, $offerPhotoService, $domains, $user): void {
            // À la création, la langue du compte, qui devient la langue d'origine.
            $offer = $offerService->create($user, $domains->require(), CurrentCountry::require(), $request->validated(), $user->preferredLocale());
            $offerPhotoService->sync($offer, $user->getKey(), $request->validated('photos', []));
        });

        return response()->noContent();
    }

    /**
     * Modifier une de ses offres.
     */
    public function update(OfferRequest $request, Offer $offer, OfferService $offerService, OfferPhotoService $offerPhotoService, DomainRegistry $domains): Response
    {
        /** @var User $user */
        $user = $request->user();
        // Saisie dans la langue du compte (décision 2026-11-18-offres-multilingues-categories-arbre).
        // Une seule étape (décision 2026-12-05-page-offre-etapes) : les autres champs gardent leur valeur actuelle, et les
        // photos ne changent que si l'étape les envoie.
        $section = $request->route('section');
        $form = (new OfferForm($user))->forRecord($offer->getKey().(is_string($section) && $section !== '' ? '.'.$section : ''));
        $data = $form->isSection() ? array_replace($form->keptInput(), $request->validated()) : $request->validated();
        // Une valeur figée, en lecture seule, n'est pas validée : celle de l'offre (décision 2026-12-06-louer-vendre-lecture-seule).
        $data = array_replace($data, $form->fixedValues());
        DB::transaction(function () use ($request, $offer, $offerService, $offerPhotoService, $domains, $user, $data, $form): void {
            // La langue choisie à l'étape « Langue », sinon celle du compte (décision 2026-11-19-contrat-langue-saisie-allemand).
            $offerService->update($offer, $domains->require(), $data, $request->validated(OfferForm::CONTENT_LOCALE) ?? $user->preferredLocale());
            if (! $form->isSection() || array_key_exists('photos', $request->validated())) {
                $offerPhotoService->sync($offer, $user->getKey(), $request->validated('photos', []));
            }
        });

        return response()->noContent();
    }

    /**
     * Retirer une de ses offres (suppression douce).
     */
    /** Une copie de son offre, en brouillon (décision 2026-12-11-dupliquer-une-offre). */
    public function duplicate(Offer $offer, OfferService $offerService): Response
    {
        $offerService->duplicate($offer);

        return response()->noContent();
    }

    /**
     * Publier son brouillon (décision 2026-11-23-publier-depublier-menu).
     */
    public function publish(Offer $offer, OfferService $offerService): Response
    {
        $offerService->changeStatus($offer, OfferStatusEnum::PUBLISHED);

        return response()->noContent();
    }

    /**
     * Repasser en brouillon son logement publié (décision 2026-11-23-publier-depublier-menu).
     */
    public function unpublish(Offer $offer, OfferService $offerService): Response
    {
        $offerService->changeStatus($offer, OfferStatusEnum::DRAFT);

        return response()->noContent();
    }

    /**
     * Prolonger la période d'affichage de son offre publiée : un abonnement, gratuit et validé tout de suite, ou à payer
     * hors de l'app et validé au back-office (décisions 2026-12-03-prolonger-offre et 2026-12-03-abonnements).
     */
    public function extend(Request $request, Offer $offer, SubscriptionService $subscriptionService): Response
    {
        $user = $request->user();
        // La formule choisie, parmi celles de son type et de son pays (décision 2026-12-04-formules-abonnement), ou un pack
        // de son compte qui a une place libre (contrat 2026-12-14-abonnements-packs).
        $subscriptionService->choose($offer, $request->input(SubscriptionExtendForm::FIELD), $user instanceof User ? $user : null);

        return response()->noContent();
    }

    /**
     * Choisir une formule de mise en avant, comme l'abonnement d'un partenaire (décision
     * 2026-12-18-mise-en-avant-comme-abonnement-partenaire) : son pack de ce type, créé ou prolongé ; ensuite, la
     * confirmation de cet achat, sa référence et comment payer (suite `next`).
     */
    public function promote(Request $request, Offer $offer, string $type, SubscriptionService $subscriptionService): JsonResponse
    {
        $user = $request->user();
        $subscription = $subscriptionService->requestPromotion($offer, $type, $request->input(SubscriptionExtendForm::FIELD), $user instanceof User ? $user : null);

        return response()->json(['next' => SubscriptionConfirmationForm::link($subscription)]);
    }

    public function destroy(Offer $offer, OfferService $offerService): Response
    {
        $offerService->delete($offer);

        return response()->noContent();
    }
}
