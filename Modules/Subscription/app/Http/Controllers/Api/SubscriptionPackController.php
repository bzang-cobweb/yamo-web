<?php

namespace Modules\Subscription\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Modules\Auth\Models\User;
use Modules\Subscription\Forms\PackAddForm;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Services\SubscriptionService;

/** Ajouter des offres à un pack, ou en retirer une, depuis ses offres (décision 2026-12-14-mes-packs) ; son détenteur seul. */
class SubscriptionPackController
{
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
        return array_values($request->validate([PackAddForm::FIELD => ['required', 'array', 'min:1'], PackAddForm::FIELD.'.*' => ['integer']])[PackAddForm::FIELD]);
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
