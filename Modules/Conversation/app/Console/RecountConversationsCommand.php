<?php

namespace Modules\Conversation\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Conversation\Models\Conversation;

/**
 * Recalcule les non lues de chaque participant (contrat 2026-12-08-conversations, étape 7 ; décision
 * 2026-12-08-conversations-nettoyage) : les messages et les étapes d'un autre (ou du système) qui lui étaient destinés
 * (`recipients` vide : tous les autres), écrits après sa dernière lecture ; sans lecture, tous. Ne corrige que les
 * compteurs faux ; `--dry-run` les montre sans rien écrire.
 *
 *     ddev artisan conversations:recount
 *     ddev artisan conversations:recount --dry-run
 */
class RecountConversationsCommand extends Command
{
    protected $signature = 'conversations:recount {--dry-run : Montrer les compteurs faux sans les corriger}';

    protected $description = 'Recalcule les non lues des participants des conversations';

    public function handle(): int
    {
        $checked = 0;
        $wrong = 0;

        Conversation::query()->select('id')->chunkById(200, function (Collection $conversations) use (&$checked, &$wrong): void {
            $ids = $conversations->modelKeys();
            $messages = DB::table('conversation_messages')->whereIn('conversation_id', $ids)
                ->get(['conversation_id', 'user_id', 'recipients', 'created_at'])
                ->groupBy('conversation_id');

            foreach (DB::table('conversation_participants')->whereIn('conversation_id', $ids)->get() as $participant) {
                $checked++;
                $count = ($messages[$participant->conversation_id] ?? collect())
                    ->filter(fn (object $message): bool => $this->counts($message, (int) $participant->user_id, $participant->last_read_at))
                    ->count();
                if ($count === (int) $participant->unread_count) {
                    continue;
                }
                $wrong++;
                $this->line(sprintf('conversation %d, compte %d : %d → %d', $participant->conversation_id, $participant->user_id, $participant->unread_count, $count));
                if (! $this->option('dry-run')) {
                    DB::table('conversation_participants')
                        ->where('conversation_id', $participant->conversation_id)
                        ->where('user_id', $participant->user_id)
                        ->update(['unread_count' => $count]);
                }
            }
        });

        $this->info(sprintf('%d participants vérifiés, %d compteurs %s.', $checked, $wrong, $this->option('dry-run') ? 'faux' : 'corrigés'));

        return self::SUCCESS;
    }

    /** Un message compte pour `$user` s'il vient d'un autre, lui était destiné et est postérieur à sa dernière lecture. */
    private function counts(object $message, int $user, ?string $lastReadAt): bool
    {
        if ((int) $message->user_id === $user) {
            return false;
        }
        if ($message->recipients !== null && ! in_array($user, array_map('intval', (array) json_decode($message->recipients, true)), true)) {
            return false;
        }
        if ($lastReadAt === null) {
            return true;
        }

        return $message->created_at > $lastReadAt;
    }
}
