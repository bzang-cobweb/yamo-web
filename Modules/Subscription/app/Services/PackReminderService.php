<?php

namespace Modules\Subscription\Services;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Models\ConversationMessage;
use Modules\Conversation\Services\ConversationService;
use Modules\Conversation\Services\MessageService;
use Modules\Subscription\Contracts\OwnsPack;
use Modules\Subscription\Contracts\Promotable;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Notifications\PackReminder;
use Modules\Subscription\Support\PackReminderText;

/**
 * Les rappels du matin (contrat 2026-12-22-rappels-de-fin-de-pack) : un pack bientôt terminé, à son dernier jour, ou un
 * premier achat impayé. Chacun une fois : par fin pour les deux premiers, repartis après une prolongation ; par achat pour
 * le dernier.
 */
final class PackReminderService
{
    /** Un premier achat impayé est relancé 3 jours après sa demande. */
    public const UNPAID_DAYS = 3;

    /** Un matin manqué se rattrape pendant 7 jours ; au-delà, le message n'apprend plus rien. */
    public const CATCH_UP_DAYS = 7;

    /** @param  int|null  $hour  seulement les packs des pays où il est cette heure ; `null`, tous */
    public function run(?int $hour = null): int
    {
        return $this->each(PackReminder::ENDING, SubscriptionPack::query()->atLocalHour($hour)
            // Le dernier jour a son message : pas les deux le même matin.
            ->whereRaw('date(expires_at) > '.SubscriptionPack::localTodaySql())
            ->whereRaw('date(expires_at) <= '.SubscriptionPack::localTodaySql(fn (Carbon $today): Carbon => $today->addDays(Setting::packEndingDays()))))
            + $this->each(PackReminder::LAST_DAY, SubscriptionPack::query()->atLocalHour($hour)->whereRaw('date(expires_at) = '.SubscriptionPack::localTodaySql()))
            + $this->each(PackReminder::PAYMENT, SubscriptionPack::query()->atLocalHour($hour)
                ->whereNull('expires_at')
                ->whereHas('subscriptions', fn (Builder $purchase) => $purchase
                    ->where('status', SubscriptionStatusEnum::PENDING)
                    ->whereNull('payment_reminded_at')
                    // Demandé il y a 3 à 10 jours, en jours du pays du pack.
                    ->whereRaw('created_at < '.SubscriptionPack::localMidnightSql(fn (Carbon $today): Carbon => $today->subDays(self::UNPAID_DAYS - 1)))
                    ->whereRaw('created_at >= '.SubscriptionPack::localMidnightSql(fn (Carbon $today): Carbon => $today->subDays(self::UNPAID_DAYS + self::CATCH_UP_DAYS)))));
    }

    /**
     * Le rappel que l'équipe peut envoyer elle-même (« ajouter un bouton rappel en backoffice ») : un paiement attendu, un pack
     * dans ses derniers jours, une fois par jour au plus (`remindedToday`) ; rien à rappeler, ou personne à prévenir : `null`.
     */
    public function manualEvent(SubscriptionPack $pack): ?string
    {
        $event = match (true) {
            // Pas encore démarré, ou fini : seulement s'il attend un paiement.
            ! $pack->isRunning() => $pack->pendingSubscription() !== null ? PackReminder::PAYMENT : null,
            $pack->expires_at->isSameDay($pack->localToday()) => PackReminder::LAST_DAY,
            $pack->pendingSubscription() !== null || $pack->canExtendDisplay() || $pack->expires_at->lte($pack->localToday()->addDays(Setting::packEndingDays())) => PackReminder::ENDING,
            default => null,
        };

        return $event !== null && ! $pack->isPaused() && $this->concernsSomething($pack) && $pack->reachableReaders()->isNotEmpty() ? $event : null;
    }

    /** L'envoie ; il vaut celui du matin, qui ne repart pas pour la même fin ou le même achat. */
    public function remind(SubscriptionPack $pack): bool
    {
        return DB::transaction(function () use ($pack): bool {
            // Le pack verrouillé : deux clics au même instant n'en envoient qu'un.
            $locked = SubscriptionPack::query()->lockForUpdate()->find($pack->getKey());
            $event = $locked === null ? null : $this->manualEvent($locked);

            return $locked !== null && $event !== null && ! $this->remindedToday($locked) && $this->deliver($locked, $event);
        });
    }

    /** Déjà rappelé aujourd'hui, par le matin ou par l'équipe (« un rappel par jour et par pack maximum »). */
    public function remindedToday(SubscriptionPack $pack): bool
    {
        $last = $this->lastSentAt($pack);

        return $last !== null && $pack->localDayOf($last)->equalTo($pack->localToday());
    }

    /** Le texte du fil, tel que le reçoit celui qui gère le pack, dans sa langue. */
    public function preview(SubscriptionPack $pack): string
    {
        $event = $this->manualEvent($pack);

        return $event === null ? '' : PackReminderText::body($pack, $event, $this->threadLocale($pack));
    }

    /** À qui il part : tous ceux qui lisent le fil. @return list<string> */
    public function recipientNames(SubscriptionPack $pack): array
    {
        return $pack->reachableReaders()->map(fn (User $reader): string => $reader->getFilamentName())->all();
    }

    /** Le dernier rappel envoyé, du matin ou de l'équipe. */
    public function lastSentAt(SubscriptionPack $pack): ?Carbon
    {
        return $pack->conversation(Conversation::TOPIC_SUBSCRIPTION)?->messages()->reorder()
            ->where('type', ConversationMessage::TYPE_EVENT)->whereIn('event', PackReminder::EVENTS)->latest('created_at')->first()?->created_at;
    }

    /** @param  Builder<SubscriptionPack>  $packs */
    private function each(string $event, Builder $packs): int
    {
        $sent = 0;
        foreach ($packs->pluck('id') as $key) {
            // Un pack en erreur n'arrête pas les suivants.
            $sent += (int) rescue(fn (): bool => DB::transaction(function () use ($event, $key): bool {
                $pack = SubscriptionPack::query()->lockForUpdate()->find($key);

                return $pack !== null && $this->send($pack, $event);
            }), false);
        }

        return $sent;
    }

    private function send(SubscriptionPack $pack, string $event): bool
    {
        return ! $this->alreadySent($pack, $event) && ! $pack->isPaused() && $this->concernsSomething($pack) && $this->deliver($pack, $event);
    }

    private function deliver(SubscriptionPack $pack, string $event): bool
    {
        $reachable = $pack->reachableReaders();
        if ($reachable->isEmpty()) {
            return false;
        }
        $text = PackReminderText::body($pack, $event, $this->threadLocale($pack));
        if ($text === '') {
            return false;
        }
        $this->markSent($pack, $event);
        // Dans la conversation du pack, sans non lu pour l'équipe ; avec son abonnement, que lit l'en-tête du fil.
        app(MessageService::class)->record(
            app(ConversationService::class)->for($pack, Conversation::TOPIC_SUBSCRIPTION),
            null,
            $event,
            $text,
            array_filter(['subscription_id' => $pack->subscriptions()->max('id')]),
            $pack->threadReaders(),
        );
        // À chacun dans sa langue ; « Vous pouvez le prolonger » seulement à qui le peut.
        $managers = $pack->subscriptionOwners()->map(fn (User $owner): int => (int) $owner->getKey());
        $reachable->each(fn (User $reader) => $reader->notify(new PackReminder(
            $pack,
            $event,
            PackReminderText::body($pack, $event, $reader->preferredLocale() ?? (string) config('app.locale'), $managers->contains((int) $reader->getKey())),
        )));

        return true;
    }

    private function threadLocale(SubscriptionPack $pack): string
    {
        return $pack->contact(suspended: true)?->preferredLocale() ?? (string) config('app.locale');
    }

    private function alreadySent(SubscriptionPack $pack, string $event): bool
    {
        return match ($event) {
            PackReminder::ENDING => $pack->ending_reminded_for?->isSameDay($pack->expires_at) === true,
            PackReminder::LAST_DAY => $pack->last_day_reminded_for?->isSameDay($pack->expires_at) === true,
            default => $pack->pendingSubscription()?->payment_reminded_at !== null,
        };
    }

    private function markSent(SubscriptionPack $pack, string $event): void
    {
        match ($event) {
            PackReminder::ENDING => $pack->forceFill(['ending_reminded_for' => $pack->expires_at])->save(),
            PackReminder::LAST_DAY => $pack->forceFill(['last_day_reminded_for' => $pack->expires_at])->save(),
            default => $pack->pendingSubscription()?->forceFill(['payment_reminded_at' => now()])->save(),
        };
    }

    /**
     * Une mise en avant sans son annonce (archivée, supprimée, désactivée), un partenaire qui n'est plus publié : rien à
     * annoncer. Un pack d'annonces vide : si, il se termine quand même.
     */
    private function concernsSomething(SubscriptionPack $pack): bool
    {
        $target = $pack->isPromotion() ? $pack->promotedTarget() : $pack->owner();
        if ($target === null) {
            return ! $pack->isPromotion() && ! $pack->isOwned();
        }

        return $target instanceof OwnsPack
            ? $target->isPublishedForDisplay()
            : ! $target instanceof Promotable || $target->canHoldPackPlace($pack->type);
    }
}
