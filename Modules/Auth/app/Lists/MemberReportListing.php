<?php

namespace Modules\Auth\Lists;

use Bza\Form\Support\Listing;
use Bza\Form\Support\ListItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;

/**
 * « Mes signalements », sous « Confidentialité » (contrat 2026-12-20-suivi-des-signalements) : les signalements du compte,
 * les plus récents d'abord ; le membre, le motif et la date, « En cours » ou « Traité » ; chacun ouvre son fil.
 */
class MemberReportListing extends Listing
{
    public static function name(): string
    {
        return 'auth.reports';
    }

    public function title(): string
    {
        return (string) __('auth::report.mine.title');
    }

    /** @return Builder<MemberReport> */
    public function query(): Builder
    {
        $query = MemberReport::query()->with('reported')->orderByDesc('created_at')->orderByDesc('id');

        return $this->user instanceof User ? $query->where('reporter_id', $this->user->getKey()) : $query->whereRaw('1 = 0');
    }

    public function item(Model $record): ListItem
    {
        /** @var MemberReport $record */
        $tag = $record->statusTag();
        $conversation = $record->conversationFor();
        $unread = $this->user instanceof User ? $record->conversationUnreadFor(MemberReport::TOPIC, $this->user) : 0;

        return ListItem::make(
            $record->getKey(),
            (string) ($record->reported?->display_name ?? __('auth::report.mine.gone')),
            $record->reason->label().' · '.$record->created_at?->translatedFormat('j M Y'),
        )
            ->tag($tag['label'], $tag['tone'])
            ->unreadCount($unread)
            ->link($conversation->appLink());
    }

    public function emptyText(): ?string
    {
        return (string) __('auth::report.mine.empty');
    }
}
