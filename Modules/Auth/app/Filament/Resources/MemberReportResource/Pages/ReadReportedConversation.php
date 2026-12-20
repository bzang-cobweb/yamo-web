<?php

namespace Modules\Auth\Filament\Resources\MemberReportResource\Pages;

use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Modules\Auth\Filament\Resources\MemberReportResource;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\MemberReportConversationRead;
use Modules\Auth\Models\User;
use Modules\Conversation\Contracts\Conversable;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Models\ConversationMessage;

/**
 * Une conversation entre le membre signalé et l'auteur du signalement, en lecture seule (contrat
 * 2026-12-20-conversations-signalees) : ses messages et ses étapes dans l'ordre, chacun avec son auteur et sa date. Rien
 * ne s'y écrit, rien n'y est marqué lu pour les membres ; chaque ouverture est enregistrée.
 */
class ReadReportedConversation extends Page
{
    use InteractsWithRecord;

    protected static string $resource = MemberReportResource::class;

    /** L'uuid de la conversation, l'une de celles des deux membres du signalement. */
    #[Locked]
    public string $conversation = '';

    public function mount(int|string $record, string $conversation): void
    {
        $this->record = $this->resolveRecord($record);
        /** @var MemberReport $report */
        $report = $this->getRecord();
        // Le droit d'abord : un refus n'enregistre aucune lecture.
        abort_unless(static::canAccess(['record' => $report]), 403);
        // Une conversation qui n'est pas entre les deux membres ne se lit pas d'ici, même en changeant l'adresse.
        $found = $report->conversationBetween($conversation);
        abort_if($found === null, 404);
        $this->conversation = $conversation;

        MemberReportConversationRead::query()->create([
            'member_report_id' => $report->getKey(),
            'conversation_id' => $found->getKey(),
            'reader_id' => Auth::id(),
            'read_at' => now(),
        ]);
    }

    /** Avec la permission de lire les conversations signalées (le super administrateur : toujours). */
    public static function canAccess(array $parameters = []): bool
    {
        $report = $parameters['record'] ?? null;

        return $report instanceof MemberReport && (Auth::user()?->can('viewConversations', $report) ?? false);
    }

    public function getTitle(): string|Htmlable
    {
        return self::label($this->found());
    }

    /** @return array<string, string> */
    public function getBreadcrumbs(): array
    {
        return [
            MemberReportResource::getUrl('index') => MemberReportResource::getPluralModelLabel(),
            MemberReportResource::getUrl('view', ['record' => $this->getRecord()]) => MemberReportResource::getRecordTitle($this->getRecord()),
            (string) __('auth::report.conversation'),
        ];
    }

    public function content(Schema $schema): Schema
    {
        $conversation = $this->found();
        $messages = $conversation->messages()->with('user')->get();

        return $schema->components([
            Section::make(__('auth::report.conversation_read_only'))
                ->description(__('auth::report.conversation_read_only_help'))
                ->schema($messages->isEmpty()
                    ? [TextEntry::make('none')->hiddenLabel()->state(__('auth::report.conversation_empty'))]
                    : $messages->map(fn (ConversationMessage $message): TextEntry => $this->line($conversation, $message))->all()),
        ]);
    }

    /** Une ligne du fil : l'auteur (ou « Stay »), la date, l'étape s'il y en a une, et le texte. */
    private function line(Conversation $conversation, ConversationMessage $message): TextEntry
    {
        $subject = $conversation->subject;
        $author = $message->user instanceof User ? $message->user->display_name : (string) __('auth::report.conversation_system');
        $step = $message->isEvent() && $subject instanceof Conversable ? $subject->conversationStepLabel($message) : null;
        $text = $message->isEvent() && $subject instanceof Conversable ? $subject->conversationStepText($message) : $message->body;

        return TextEntry::make('message_'.$message->getKey())
            ->label($author.' · '.$message->created_at?->translatedFormat('j M Y, H:i'))
            ->state($text ?? '—')
            ->hint($step)
            ->hintColor('gray');
    }

    /** La conversation lue, rechargée parmi celles des deux membres. */
    private function found(): Conversation
    {
        /** @var MemberReport $report */
        $report = $this->getRecord();
        $conversation = $report->conversationBetween($this->conversation);
        abort_if($conversation === null, 404);

        return $conversation;
    }

    /** Ce dont parle une conversation, comme sur la carte de « Messages » de l'auteur du signalement : « Demande de séjour · Studio… ». */
    public static function label(Conversation $conversation, ?MemberReport $report = null): string
    {
        $subject = $conversation->subject;
        $reader = $report?->reporter ?? $conversation->participants()->first();
        if (! $subject instanceof Conversable || ! $reader instanceof User) {
            return (string) __('auth::report.conversation');
        }
        $card = $subject->conversationCard($conversation->topic, $reader);

        return implode(' · ', array_filter([$card['kind'] ?? null, $card['name'] ?? null]));
    }
}
