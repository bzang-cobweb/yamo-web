<?php

namespace Modules\Auth\Lists;

use App\Support\MediaUrl;
use Bza\Form\Support\Listing;
use Bza\Form\Support\ListItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;

/**
 * « Signalements », sous « Confidentialité » (contrat 2026-12-20-suivi-des-signalements) : les signalements du compte,
 * les plus récents d'abord ; le membre (ou l'annonce et son annonceur, contrat 2026-12-21-signaler-une-annonce), le
 * motif et la date, « En cours » ou « Traité » ; chacun ouvre son fil.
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
        $query = MemberReport::query()->with(['reported', 'offer.media'])->orderByDesc('created_at')->orderByDesc('id');

        return $this->user instanceof User ? $query->where('reporter_id', $this->user->getKey()) : $query->whereRaw('1 = 0');
    }

    public function item(Model $record): ListItem
    {
        /** @var MemberReport $record */
        $tag = $record->statusTag();
        $conversation = $record->conversationFor();
        $unread = $this->user instanceof User ? $record->conversationUnreadFor(MemberReport::TOPIC, $this->user) : 0;

        $member = (string) ($record->reported?->display_name ?? '') ?: (string) __('auth::report.mine.gone');
        $line = $record->reason->label().' · '.$record->created_at?->translatedFormat('j M Y');
        // Une annonce : elle en titre, son annonceur dessous ; un membre : son nom (décision
        // 2026-12-22-cartes-signalements-annonce-en-titre).
        $offer = $record->isAboutOffer() ? ($record->offerTitle() ?? (string) __('auth::report.mine.offer_gone')) : null;

        // La photo de l'annonce, sinon sa première lettre ; celle du membre, sinon l'icône d'utilisateur, comme « Membres
        // bloqués » : à la même taille.
        return ($offer === null
            // Un avis, ou une réponse : « Avis de Awa » (contrat 2027-01-01-signaler-un-avis).
            ? ListItem::make($record->getKey(), $record->isAboutReview() ? $record->subjectName() : $member, $line)
                ->avatar(MediaUrl::onRequestHost($record->reported?->publicAvatarUrl('list')), '', inline: true)
            : ListItem::make($record->getKey(), $offer, __('auth::report.mine.host', ['name' => $member])."\n".$line)
                ->avatar(MediaUrl::onRequestHost($record->offerPhotoUrl()), Str::upper(Str::substr($offer, 0, 1)), inline: true))
            ->tag($tag['label'], $tag['tone'])
            ->unreadCount($unread)
            ->link($conversation->appLink());
    }

    /** Sous les filtres, en titre, leur nombre, comme les autres listes (décision 2026-11-22-listes-nombre-en-tete). */
    public function headingFor(array $filters, ?string $search = null): ?array
    {
        $count = $this->countFor($search, $filters);

        return $count === 0 ? null : ['title' => trans_choice('auth::report.mine.count', $count, ['count' => $count]), 'subtitle' => null];
    }

    public function emptyText(): ?string
    {
        return (string) __('auth::report.mine.empty');
    }
}
