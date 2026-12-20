<?php

namespace Modules\Auth\Lists;

use App\Support\MediaUrl;
use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Listing;
use Bza\Form\Support\ListItem;
use Bza\Form\Support\Submission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Auth\Models\MemberBlock;
use Modules\Auth\Models\User;
use Modules\Notification\Support\ActorData;

/**
 * « Membres bloqués », sous « Confidentialité » (contrat 2026-12-20-bloquer-un-membre) : les membres que le compte a
 * bloqués, les plus récents d'abord, chacun avec « Débloquer » (après confirmation).
 */
class BlockedMemberListing extends Listing
{
    public static function name(): string
    {
        return 'auth.blocked';
    }

    public function title(): string
    {
        return (string) __('auth::block.list');
    }

    /** @return Builder<MemberBlock> */
    public function query(): Builder
    {
        $query = MemberBlock::query()->with('blocked')->whereHas('blocked')->orderByDesc('created_at')->orderByDesc('id');

        return $this->user instanceof User ? $query->where('blocker_id', $this->user->getKey()) : $query->whereRaw('1 = 0');
    }

    public function item(Model $record): ListItem
    {
        /** @var MemberBlock $record */
        $member = $record->blocked;

        return ListItem::make(
            $record->getKey(),
            (string) $member?->display_name,
            (string) __('auth::block.since', ['date' => $record->created_at?->translatedFormat('j M Y')]),
        )
            ->avatar(MediaUrl::onRequestHost($member?->publicAvatarUrl('list')), ActorData::nameInitials((string) $member?->display_name), inline: true)
            ->action(
                (string) __('auth::block.unblock'),
                confirm: (string) __('auth::block.unblock_title', ['name' => (string) $member?->display_name]),
                submission: Submission::toRoute(
                    'api.v1.members.unblock',
                    SuccessAction::BACK,
                    (string) __('auth::block.unblocked'),
                    parameters: ['member' => $record->blocked_id],
                ),
            );
    }

    public function emptyText(): ?string
    {
        return (string) __('auth::block.empty');
    }
}
