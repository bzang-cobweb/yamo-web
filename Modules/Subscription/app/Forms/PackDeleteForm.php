<?php

namespace Modules\Subscription\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Models\User;
use Modules\Subscription\Models\SubscriptionPack;

/**
 * « Supprimer le pack » depuis sa page, dans un panneau à la hauteur de son contenu (« ajouter un lien supprimer dans
 * page pack », « formulaires s'ouvrent sur panel avec hauteur adaptée ») : `?record={pack}` ; ce qui sera supprimé, puis
 * « Supprimer » en rouge, envoyé à `DELETE /api/v1/subscription-packs/{pack}` (décision 2026-12-14-supprimer-un-pack).
 * Son détenteur seul, un pack pas encore en cours.
 *
 * L'abonnement d'un partenaire et ceux d'une annonce (« À la une », « En vedette dans la région ») se suppriment de même,
 * sous le mot « abonnement » (décision 2026-12-18-supprimer-abonnement-partout).
 */
final class PackDeleteForm extends Form
{
    private ?SubscriptionPack $pack = null;

    public static function name(): string
    {
        return 'subscription.pack.delete';
    }

    public function forRecord(string $key): static
    {
        abort_unless(ctype_digit($key), 404);
        $pack = SubscriptionPack::query()->find((int) $key) ?? abort(404);
        Gate::forUser($this->user)->authorize('delete', $pack);
        $this->pack = $pack;

        return $this;
    }

    /**
     * Le lien rouge « Supprimer » en bas de la page du pack ou de l'abonnement, pour qui peut le supprimer ; sinon `null`
     * (décision 2026-12-15-lien-supprimer-rouge).
     *
     * @return array<string, mixed>|null
     */
    public static function link(SubscriptionPack $pack, User $user): ?array
    {
        if (! Gate::forUser($user)->allows('delete', $pack)) {
            return null;
        }

        return ['key' => 'remove', 'label' => (string) __('subscription::subscription.pack.menu_delete'), 'icon' => null, 'description' => null, 'form' => self::name(), 'record' => (string) $pack->getKey(), 'opens_in' => 'sheet', 'destructive' => true];
    }

    /** Un abonnement plutôt qu'un pack : celui d'un partenaire, ou la mise en avant d'une annonce. */
    private function isSubscription(): bool
    {
        return $this->pack !== null && ($this->pack->owner() !== null || $this->pack->isPromotion());
    }

    public function fields(): array
    {
        return [];
    }

    public function navigationTitle(): string
    {
        return (string) __($this->isSubscription() ? 'subscription::subscription.delete.title' : 'subscription::subscription.pack.delete_title');
    }

    /** Son nom sous « Supprimer le pack », dans la barre du panneau (décision 2026-12-18-supprimer-pack-sous-titre). */
    public function navigationSubtitle(): ?string
    {
        // Une mise en avant : le titre de son annonce, comme sa page.
        $target = $this->pack?->isPromotion() ? $this->pack->promotedTarget() : null;

        return $target !== null ? $target->subscriptionTitle(app()->getLocale()) : $this->pack?->displayLabel(app()->getLocale());
    }

    /** Dans le contenu, sa taille s'il a un nom (« Pack 10 offres »), comme le sous-titre de sa page. */
    public function title(): ?string
    {
        if ($this->pack?->isPromotion()) {
            return $this->pack->kindLabel(app()->getLocale());
        }

        return $this->isSubscription() ? null : $this->pack?->pageSubtitle(app()->getLocale());
    }

    public function subtitle(): ?string
    {
        return null;
    }

    /** « Supprimer ce pack ? Sa demande, ses paiements et ses messages… C'est définitif. » */
    public function description(): ?string
    {
        return (string) __($this->isSubscription() ? 'subscription::subscription.delete.confirm' : 'subscription::subscription.pack.delete_confirm');
    }

    public function fitsContent(): bool
    {
        return true;
    }

    public function submitLabel(): string
    {
        return (string) __('subscription::subscription.pack.menu_delete');
    }

    public function submission(): ?Submission
    {
        return $this->pack === null ? null : Submission::toRoute('api.v1.subscription-packs.destroy', SuccessAction::BACK, (string) __($this->isSubscription() ? 'subscription::subscription.delete.done' : 'subscription::subscription.pack.deleted'), true, ['pack' => $this->pack->getKey()]);
    }
}
