<?php

namespace Modules\Auth\Services;

use Illuminate\Support\Facades\DB;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;
use Modules\Auth\Notifications\MemberReportUpdated;
use Modules\Auth\Support\NotificationSettings;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Notifications\MessageReceived;
use Modules\Conversation\Services\ConversationService;
use Modules\Conversation\Services\MessageService;

/**
 * Le fil d'un signalement, entre son auteur et l'équipe (contrat 2026-12-20-suivi-des-signalements) : ouvert avec le
 * signalement, l'auteur y ajoute des faits, l'équipe y répond depuis le back-office et y dit qu'il est traité, sans
 * jamais dire la mesure prise. Le membre signalé n'y est jamais.
 */
final class MemberReportThreadService
{
    public function __construct(
        private readonly ConversationService $conversations,
        private readonly MessageService $messages,
    ) {}

    /** Un signalement vient d'être fait : son fil, et l'équipe avertie (décision 2026-12-23-tout-lecteur-du-fil-averti). */
    public function start(MemberReport $report): void
    {
        $line = $this->open($report)->messages()->first();
        $team = MemberReport::team($report->countryId());
        if ($line === null || $team === null || $team->is($report->reporter)) {
            return;
        }

        $team->notify(new MessageReceived($line));
    }

    /** Son fil, créé au premier besoin avec le signalement en première ligne ; sans alerte, celle-ci part de `start()`. */
    public function open(MemberReport $report): Conversation
    {
        return DB::transaction(function () use ($report): Conversation {
            $conversation = $this->conversations->for($report, MemberReport::TOPIC);
            if (! $conversation->messages()->exists()) {
                $message = $this->messages->record($conversation, $report->reporter, MemberReport::EVENT_REPORTED, $report->message, ['reason' => $report->reason->value]);
                // À la date du signalement, pour un signalement d'avant ce fil.
                $message->forceFill(['created_at' => $report->created_at])->save();
                Conversation::query()->whereKey($conversation->getKey())->update(['last_message_at' => $report->created_at]);
                $conversation->last_message_at = $report->created_at;
            }

            return $conversation;
        });
    }

    /**
     * Un message de son auteur, à l'équipe ; un signalement traité repasse à traiter (la mesure prise reste).
     */
    public function write(MemberReport $report, User $author, string $text): void
    {
        $conversation = $this->open($report);
        $team = MemberReport::team($report->countryId());
        $this->messages->send($conversation, $author, $text, $team === null || $team->is($author) ? [] : [$team]);
        if ($report->handled_at !== null) {
            $report->forceFill(['handled_at' => null, 'handled_by' => null])->save();
        }
    }

    /** Une réponse de l'équipe, signée « Stay » (sans auteur), à son auteur. */
    public function reply(MemberReport $report, ?User $by, string $text): void
    {
        $conversation = $this->open($report);
        $line = $this->messages->record($conversation, null, MemberReport::EVENT_REPLY, $text, ['by' => $by?->getKey()], $this->reporter($report));
        $report->reporter?->notify(new MemberReportUpdated($report, (string) $line->body, NotificationSettings::MESSAGES));
    }

    /** Il est traité : une étape à son auteur, « pris les mesures nécessaires », sans dire lesquelles. */
    public function handled(MemberReport $report): void
    {
        $conversation = $this->open($report);
        $this->messages->record($conversation, null, MemberReport::EVENT_HANDLED, null, null, $this->reporter($report));
        // Traité, il est lu, même sans avoir ouvert « Messages » (décision 2026-12-22-lu-par-l-equipe).
        $this->messages->markReadByTeam($conversation);
        $report->reporter?->notify(new MemberReportUpdated($report, (string) __('auth::report.thread.handled_text')));
    }

    /** @return list<User> */
    private function reporter(MemberReport $report): array
    {
        return $report->reporter === null ? [] : [$report->reporter];
    }
}
