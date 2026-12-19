<?php

namespace Modules\Subscription\Support;

use Illuminate\Database\Eloquent\Model;
use Modules\Auth\Models\User;
use Modules\Conversation\Contracts\Conversable;
use Modules\Conversation\Models\Conversation;
use Modules\Subscription\Contracts\OwnsPack;
use Modules\Subscription\Contracts\Packable;
use Modules\Subscription\Contracts\Promotable;
use Modules\Subscription\Contracts\Subscribable;
use Modules\Subscription\Forms\SubscriptionExtendForm;
use Modules\Subscription\Lists\SubscriptionHistoryListing;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Services\SubscriptionService;

/**
 * « Prolonger » et « Abonnement » d'une offre ou d'un partenaire (décisions 2026-12-03-abonnements et
 * 2026-12-04-formules-abonnement), les mêmes pour la page d'un partenaire et celle d'une offre (décision
 * 2026-12-05-page-offre) : « Prolonger » ouvre l'écran des formules quand il est permis et qu'une formule est proposée ;
 * le lien « Abonnement » de la page mène au fil d'abonnement, aux formules ou à la page « Abonnement ».
 */
final class ExtendAction
{
    /**
     * Ce qu'ouvre le lien « Abonnement » d'une page, une fois publié (décision 2026-12-05-page-partenaire-abonnement-toujours) :
     * pour qui le gère, son fil d'abonnement ; sans fil encore et prolongeable, l'écran des formules (décision
     * 2026-12-05-abonnement-ouvre-les-formules) ; sinon la page « Abonnement » ; pour un autre compte, une ligne à lire.
     * `null` : pas publié (brouillon, archivé, en validation, refusé), pas de lien.
     *
     * @return array<string, mixed>|null
     */
    public static function pageTarget(Subscribable&Model $target, User $user, bool $allowed): ?array
    {
        if (! $target->isPublishedForDisplay()) {
            return null;
        }
        $owner = $target->subscriptionOwners()->contains(fn (User $candidate): bool => (int) $candidate->getKey() === (int) $user->getKey());
        $thread = $owner ? self::threadPage($target, $user) : null;
        $extend = $owner && $thread === null ? self::record($target, $allowed) : null;

        return match (true) {
            $thread !== null => ['link' => $thread],
            $extend !== null => ['form' => SubscriptionExtendForm::name(), 'record' => $extend],
            $owner => ['list' => SubscriptionHistoryListing::name(), 'filter' => SubscriptionHistoryListing::filterFor($target)],
            default => ['info' => true],
        };
    }

    /** La page de la dernière notification du fil d'abonnement de `$target` que `$user` voit, ou `null`. */
    public static function threadPage(Subscribable&Model $target, User $user): ?string
    {
        // Sa conversation d'abonnement, s'il y participe (chantier 2026-12-08-conversations) ; un partenaire, celle de son
        // pack (décision 2026-12-16-pack-partenaire).
        if ($target instanceof OwnsPack) {
            $target = $target->subscriptionPack;
        }

        return $target instanceof Conversable ? $target->conversationLinkFor(Conversation::TOPIC_SUBSCRIPTION, $user) : null;
    }

    /**
     * L'enregistrement du formulaire « Prolonger » (« offer.3 ») quand il est proposé : permis (`$allowed`, la règle
     * `extend` : publié, dans ses derniers jours, fini ou sans dates, sans abonnement en attente), d'un type déclaré, et
     * avec une formule proposée ; sinon `null`. La carte et la page « Abonnement » (décision
     * 2026-12-04-page-abonnement-prolonger) suivent cette règle.
     */
    public static function record(Subscribable&Model $target, bool $allowed, ?string $type = null): ?string
    {
        // Le pack d'un partenaire : les formules du partenaire (décision 2026-12-16-pack-partenaire).
        if ($target instanceof SubscriptionPack && ($owner = $target->owner()) !== null) {
            return self::record($owner, $allowed && $owner->isPublishedForDisplay() && $owner->canExtendDisplay());
        }
        if (! $allowed) {
            return null;
        }
        // `$type` : un pack de ce type (une mise en avant, contrat 2026-12-18-mise-en-avant-par-packs).
        $type ??= app(SubscribableTypes::class)->typeOf($target);
        // Une formule proposée, ou un pack de son compte où entrer (contrat 2026-12-14-abonnements-packs).
        $service = app(SubscriptionService::class);
        // Une offre : seulement un pack de son compte où entrer (contrat 2026-12-14-acheter-un-pack).
        $choices = match (true) {
            // Une mise en avant : ses formules, sans achat en attente de paiement, comme un partenaire (décision
            // 2026-12-18-mise-en-avant-comme-abonnement-partenaire).
            $target instanceof Promotable && app(SubscribableTypes::class)->isPromotion($type) => SubscriptionPack::query()->find($target->packIdFor($type))?->pendingSubscription() !== null
                ? collect()
                : $service->promotionPlansFor($target, (string) $type),
            $target instanceof Packable => $service->packsFor($target, $type),
            default => $service->plansFor($target),
        };
        if ($type === null || $choices->isEmpty()) {
            return null;
        }

        return $type.'.'.$target->getKey();
    }
}
