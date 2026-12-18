<?php

namespace Modules\Subscription\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Modules\Auth\Models\User;
use Modules\Subscription\Forms\PackAddForm;
use Modules\Subscription\Forms\PackRenameForm;
use Modules\Subscription\Forms\PackTakeForm;
use Modules\Subscription\Forms\SubscriptionConfirmationForm;
use Modules\Subscription\Forms\SubscriptionExtendForm;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Services\SubscriptionService;
use Modules\Subscription\Support\SubscribableTypes;

/**
 * Acheter un pack depuis « Tarifs », le prolonger depuis sa page (contrat 2026-12-14-acheter-un-pack) ; y ajouter des
 * offres, ou en retirer une (décision 2026-12-14-mes-packs) ; son détenteur seul.
 */
class SubscriptionPackController
{
    public function buy(Request $request, Subscription $plan, SubscriptionService $service): Response
    {
        // Son nom, obligatoire à l'achat (décision 2026-12-15-nom-du-pack).
        $name = $request->validate([PackRenameForm::FIELD => ['required', 'string', 'max:'.PackRenameForm::MAX]])[PackRenameForm::FIELD];
        $service->buyPack((int) $this->user($request)->getKey(), $plan, $this->user($request), (string) $name);

        return response()->noContent();
    }

    /**
     * Prend un pack de la formule choisie, nommé, sans offre, depuis « Les packs » (décision 2026-12-16-les-packs-en-panneau) ;
     * une formule qui ne lui est pas proposée : une erreur sur `plan`.
     */
    public function choose(Request $request, SubscriptionService $service): Response
    {
        $data = $request->validate([
            PackTakeForm::PLAN => ['required'],
            PackRenameForm::FIELD => ['required', 'string', 'max:'.PackRenameForm::MAX],
        ]);
        // Le sélecteur envoie une liste d'un choix.
        $choice = is_array($data[PackTakeForm::PLAN]) ? ($data[PackTakeForm::PLAN][0] ?? null) : $data[PackTakeForm::PLAN];
        $plan = is_numeric($choice) ? Subscription::query()->find((int) $choice) : null;
        if (! $plan instanceof Subscription) {
            throw ValidationException::withMessages([PackTakeForm::PLAN => __('subscription::subscription.choose')]);
        }
        try {
            $service->buyPack((int) $this->user($request)->getKey(), $plan, $this->user($request), trim((string) $data[PackRenameForm::FIELD]));
        } catch (ValidationException) {
            throw ValidationException::withMessages([PackTakeForm::PLAN => __('subscription::subscription.choose')]);
        }

        return response()->noContent();
    }

    /**
     * Prend un pack de la formule choisie, nommé, pour la cible `{type}.{id}` (une offre) et l'y met (décision
     * 2026-12-16-prendre-un-pack-depuis-une-offre) ; son compte seul (la règle `extend` de la cible).
     */
    public function take(Request $request, string $type, int $id, SubscriptionService $service): Response|JsonResponse
    {
        $target = app(SubscribableTypes::class)->find($type, $id) ?? abort(404);
        Gate::forUser($this->user($request))->authorize('extend', $target);
        $data = $request->validate([
            PackTakeForm::PLAN => ['required'],
            PackRenameForm::FIELD => ['required', 'string', 'max:'.PackRenameForm::MAX],
        ]);
        // Le sélecteur envoie une liste d'un choix.
        $plan = is_array($data[PackTakeForm::PLAN]) ? ($data[PackTakeForm::PLAN][0] ?? null) : $data[PackTakeForm::PLAN];
        // Le type de pack : celui de l'adresse (`offer_featured` pour « À la une », contrat 2026-12-18-mise-en-avant-par-packs).
        $pack = $service->buyPackFor($target, $plan, trim((string) $data[PackRenameForm::FIELD]), $this->user($request), $type);

        // Payant : l'étape suivante, la confirmation de cet achat, sa référence et comment payer (décision
        // 2026-12-18-prendre-un-pack-confirmation) ; gratuit, validé aussitôt : rien, le panneau se ferme.
        $pending = $pack->pendingSubscription();

        return $pending === null ? response()->noContent() : response()->json(['next' => SubscriptionConfirmationForm::link($pending)]);
    }

    /** Son nom, obligatoire, 50 caractères au plus (décision 2026-12-15-nom-du-pack). */
    public function update(Request $request, SubscriptionPack $pack): Response
    {
        $name = $request->validate([PackRenameForm::FIELD => ['required', 'string', 'max:'.PackRenameForm::MAX]])[PackRenameForm::FIELD];
        $pack->update(['name' => trim((string) $name)]);

        return response()->noContent();
    }

    public function delete(SubscriptionPack $pack, SubscriptionService $service): Response
    {
        $service->deletePack($pack);

        return response()->noContent();
    }

    public function extend(Request $request, SubscriptionPack $pack, SubscriptionService $service): Response
    {
        $choice = $request->validate([SubscriptionExtendForm::FIELD => ['required']])[SubscriptionExtendForm::FIELD];
        $service->request($pack, $service->planFor($pack, $choice), $this->user($request));

        return response()->noContent();
    }

    public function store(Request $request, SubscriptionPack $pack, SubscriptionService $service): Response
    {
        $service->addToPack($pack, $this->chosen($request), $this->user($request));

        return response()->noContent();
    }

    public function destroy(Request $request, SubscriptionPack $pack, int $offer, SubscriptionService $service): Response
    {
        $service->removeFromPack($pack, [$offer], $this->user($request));

        return response()->noContent();
    }

    /** @return list<int|string> */
    private function chosen(Request $request): array
    {
        // Une offre (le sélecteur du formulaire), ou plusieurs.
        $chosen = $request->validate([PackAddForm::FIELD => ['required']])[PackAddForm::FIELD];
        $chosen = is_array($chosen) ? $chosen : [$chosen];
        if (! collect($chosen)->every(fn (mixed $id): bool => is_numeric($id))) {
            throw ValidationException::withMessages([PackAddForm::FIELD => __('subscription::subscription.pack.choose')]);
        }

        return array_values($chosen);
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
