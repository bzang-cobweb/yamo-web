<?php

namespace Modules\Subscription\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Services\ConversationService;
use Modules\Conversation\Services\MessageService;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Notifications\PackDaysAdded;
use Modules\Subscription\Support\PackDaysText;

/**
 * L'équipe ajoute des jours à un pack (contrat 2026-12-23-ajouter-des-jours-a-un-pack) : sa fin est repoussée, sans achat, et
 * celui qui le gère prévenu.
 */
final class PackDaysService
{
    public const MAX = 365;

    /**
     * Un pack qui a couru, d'un compte qui existe encore, et, pour une mise en avant ou un partenaire, sa cible toujours là.
     * Jamais payé : c'est son paiement qui le démarre.
     */
    public function accepts(SubscriptionPack $pack): bool
    {
        if ($pack->starts_at === null || $pack->expires_at === null || $pack->user?->trashed() === true) {
            return false;
        }

        return match (true) {
            $pack->isPromotion() => $pack->promotedTarget() !== null,
            $pack->isOwned() => $pack->owner() !== null,
            default => true,
        };
    }

    /**
     * `$shownEnd` : la fin que lisait l'équipe en confirmant ; changée depuis (un double clic, un paiement validé entre-temps),
     * rien n'est ajouté.
     */
    public function add(SubscriptionPack $pack, int $days, string $reason, ?User $by, CarbonInterface $shownEnd): bool
    {
        if ($days < 1 || $days > self::MAX || trim($reason) === '') {
            return false;
        }

        return DB::transaction(function () use ($pack, $days, $reason, $by, $shownEnd): bool {
            $locked = SubscriptionPack::query()->lockForUpdate()->find($pack->getKey());
            if ($locked === null || ! $this->accepts($locked) || ! $locked->expires_at->isSameDay($shownEnd)) {
                return false;
            }
            $previous = $locked->expires_at->copy();
            $locked->addDays($days);
            $locked->addedDays()->create([
                'days' => $days, 'previous_end' => $previous, 'new_end' => $locked->expires_at, 'reason' => trim($reason), 'added_by' => $by?->getKey(),
            ]);
            $this->tell($locked, $days, restarted: $locked->starts_at->gt($previous));

            return true;
        });
    }

    /** À tous ceux qui lisent le fil : dans la conversation du pack, puis par e-mail et SMS ; un compte suspendu ne le lit que dans son fil, à son retour. */
    private function tell(SubscriptionPack $pack, int $days, bool $restarted): void
    {
        $readers = $pack->threadReaders();
        if ($readers->isEmpty()) {
            return;
        }
        $text = fn (?User $reader, bool $inThread = false): string => PackDaysText::body($pack, $days, $restarted, $reader?->preferredLocale() ?? (string) config('app.locale'), $inThread);
        app(MessageService::class)->record(
            app(ConversationService::class)->for($pack, Conversation::TOPIC_SUBSCRIPTION),
            null,
            PackDaysAdded::EVENT,
            $text($pack->contact(suspended: true), inThread: true),
            array_filter(['subscription_id' => $pack->subscriptions()->max('id')]),
            $readers,
        );
        $pack->reachableReaders()->each(fn (User $reader) => $reader->notify(new PackDaysAdded($pack, $text($reader))));
    }
}
