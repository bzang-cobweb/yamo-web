<?php

namespace Modules\Partner\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Modules\Auth\Models\User;
use Modules\Partner\Forms\PartnerForm;
use Modules\Partner\Http\Requests\PartnerRequest;
use Modules\Partner\Models\Partner;
use Modules\Partner\Services\PartnerLogoService;
use Modules\Partner\Services\PartnerService;
use Modules\Subscription\Forms\SubscriptionConfirmationForm;
use Modules\Subscription\Forms\SubscriptionExtendForm;
use Modules\Subscription\Services\SubscriptionService;

/**
 * « Mes partenaires » : proposer, modifier et retirer un partenaire depuis l'app (décision
 * 2026-11-24-partenaires-par-les-membres).
 */
class MyPartnerController
{
    public function store(PartnerRequest $request, PartnerService $partnerService, PartnerLogoService $partnerLogoService): Response
    {
        /** @var User $user */
        $user = $request->user();
        $form = new PartnerForm($user);

        DB::transaction(function () use ($request, $partnerService, $partnerLogoService, $user, $form): void {
            $partner = $partnerService->propose($user, $request->validated(), $form->locale());
            $partnerLogoService->sync($partner, $user->getKey(), $request->validated(PartnerLogoService::FIELD, []));
        });

        return response()->noContent();
    }

    public function update(PartnerRequest $request, Partner $partner, PartnerService $partnerService, PartnerLogoService $partnerLogoService, ?string $section = null): Response
    {
        /** @var User $user */
        $user = $request->user();

        DB::transaction(function () use ($request, $partner, $partnerService, $partnerLogoService, $user, $section): void {
            // La langue choisie à l'étape « Langue », sinon celle du compte.
            $form = (new PartnerForm($user))->forRecord($section === null ? (string) $partner->getKey() : $partner->getKey().'.'.$section);
            // Une seule étape (décision 2026-12-05-page-partenaire) : seulement ses champs ; le logo n'est touché que
            // par l'étape qui l'a.
            $fields = $form->editedFields();
            $partnerService->change($partner, $request->validated(), $form->locale(), $user, $fields);
            if (in_array(PartnerLogoService::FIELD, $fields, true)) {
                $partnerLogoService->sync($partner, $user->getKey(), $request->validated(PartnerLogoService::FIELD, []));
            }
        });

        return response()->noContent();
    }

    /**
     * Prolonger l'affichage de son partenaire : un abonnement, gratuit et validé tout de suite, ou à payer hors de l'app
     * et validé au back-office (décision 2026-12-03-abonnements).
     */
    public function extend(Request $request, Partner $partner, SubscriptionService $subscriptionService): JsonResponse
    {
        $user = $request->user();
        // La formule choisie, parmi celles de son type et de son pays (décision 2026-12-04-formules-abonnement).
        $plan = $subscriptionService->planFor($partner, $request->input(SubscriptionExtendForm::FIELD));
        $subscription = $subscriptionService->request($partner, $plan, $user instanceof User ? $user : null);

        // L'étape suivante, ouverte par l'app à la place du formulaire (suite `next`, décision 2026-12-17-etape-apres-envoi) :
        // la confirmation de cet achat, sa référence et comment payer.
        return response()->json(['next' => SubscriptionConfirmationForm::link($subscription)]);
    }

    /**
     * « Mettre en vedette » : la formule choisie, dans son pack « En vedette » créé au premier achat puis prolongé, comme
     * la mise en avant d'une annonce ; puis sa confirmation (contrat 2026-12-20-partenaire-en-vedette).
     */
    public function promote(Request $request, Partner $partner, SubscriptionService $subscriptionService): JsonResponse
    {
        $user = $request->user();
        $subscription = $subscriptionService->requestPromotion($partner, Partner::FEATURED, $request->input(SubscriptionExtendForm::FIELD), $user instanceof User ? $user : null);

        return response()->json(['next' => SubscriptionConfirmationForm::link($subscription)]);
    }

    public function destroy(Partner $partner): Response
    {
        $partner->delete();

        return response()->noContent();
    }
}
