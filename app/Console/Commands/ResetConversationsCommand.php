<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Models\ConversationMessage;
use Modules\Offer\Models\OfferMessage;
use Modules\Offer\Notifications\BookingMessageReceived;
use Modules\Offer\Notifications\OfferMessageReceived;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Notifications\SubscriptionMessageReceived;
use Modules\Subscription\Services\SubscriptionService;

use function Laravel\Prompts\confirm;

/**
 * Remet les conversations à zéro au lieu de reprendre les anciens fils (décision 2026-12-08-conversations-remises-a-zero) :
 * supprime toutes les conversations, les échanges sur une offre et les anciennes notifications de message, puis
 * recrée les demandes de démonstration (`booking:reset`), les fils des partenaires (`partner:reset`) et les étapes
 * des abonnements existants, à leurs dates, déjà lues. Les alertes d'étapes d'abonnement restent. Jamais en
 * production.
 *
 *     ddev artisan conversations:reset          # demande confirmation
 *     ddev artisan conversations:reset --force  # sans confirmation
 */
class ResetConversationsCommand extends Command
{
    protected $signature = 'conversations:reset {--force : Sans demander de confirmation}';

    protected $description = 'Supprime toutes les conversations et les anciens messages, puis les recrée';

    /** Les anciennes notifications de message, remplacées par les conversations. */
    private const LEGACY_MESSAGES = [BookingMessageReceived::class, OfferMessageReceived::class, SubscriptionMessageReceived::class];

    public function handle(SubscriptionService $subscriptionService): int
    {
        if (app()->isProduction()) {
            $this->error('Refusé en production.');

            return self::FAILURE;
        }

        $conversations = Conversation::query()->count();
        $legacy = DatabaseNotification::query()->whereIn('type', self::LEGACY_MESSAGES)->count();

        if (! $this->option('force') && ! confirm("Supprimer {$conversations} conversations et {$legacy} anciennes notifications de message, puis les recréer ?", default: false)) {
            $this->info('Rien n\'a été modifié.');

            return self::SUCCESS;
        }

        DB::transaction(function (): void {
            DatabaseNotification::query()->whereIn('type', self::LEGACY_MESSAGES)->delete();
            // Participants et messages partent avec leur conversation (clés en cascade).
            Conversation::query()->delete();
            OfferMessage::query()->delete();
        });

        $this->callSilently('booking:reset', ['--force' => true]);
        $this->callSilently('partner:reset', ['--force' => true]);

        DB::transaction(function () use ($subscriptionService): void {
            UserSubscription::query()->orderBy('created_at')->orderBy('id')->get()->each(fn (UserSubscription $subscription) => $subscriptionService->replay($subscription));
            // L'historique est déjà lu ; chaque conversation garde la date de son dernier message.
            $replayed = Conversation::query()->where('topic', Conversation::TOPIC_SUBSCRIPTION);
            DB::table('conversation_participants')->whereIn('conversation_id', (clone $replayed)->select('id'))->update(['last_read_at' => now(), 'unread_count' => 0]);
            (clone $replayed)->get()->each(fn (Conversation $conversation) => $conversation->update([
                'last_message_at' => ConversationMessage::query()->where('conversation_id', $conversation->getKey())->max('created_at'),
            ]));
        });

        $this->info(sprintf(
            'Supprimées : %d conversations et %d anciennes notifications de message. Recréées : %s.',
            $conversations,
            $legacy,
            Conversation::query()->selectRaw('topic, count(*) as total')->groupBy('topic')->pluck('total', 'topic')->map(fn ($total, $topic) => "{$total} {$topic}")->implode(', '),
        ));

        return self::SUCCESS;
    }
}
