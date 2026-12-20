<?php

namespace Modules\Auth\Lists;

use App\Support\MediaUrl;
use Bza\Form\Support\AppScreen;
use Bza\Form\Support\Listing;
use Bza\Form\Support\ListItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Auth\Forms\MemberBlockForm;
use Modules\Auth\Models\MemberBlock;
use Modules\Auth\Models\User;

/**
 * « Membres bloqués », sous « Confidentialité » (contrat 2026-12-20-bloquer-un-membre) : les membres que le compte a
 * bloqués, les plus récents d'abord, chacun avec « Débloquer », qui ouvre la confirmation dans un panneau.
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
            // Sa photo, sinon l'icône d'utilisateur, sans initiales (« la liste membres bloqués l'icon utilisateur »).
            ->avatar(MediaUrl::onRequestHost($member?->publicAvatarUrl('list')), '', inline: true)
            // « Débloquer » ouvre la même confirmation que depuis son profil, dans un panneau à sa hauteur.
            ->action((string) __('auth::block.unblock'), form: MemberBlockForm::name(), record: $record->blocked_id, opensIn: AppScreen::SHEET);
    }

    /** Sous les filtres, en titre, leur nombre, comme les autres listes (décision 2026-11-22-listes-nombre-en-tete). */
    public function headingFor(array $filters, ?string $search = null): ?array
    {
        $count = $this->countFor($search, $filters);

        return $count === 0 ? null : ['title' => trans_choice('auth::block.list_count', $count, ['count' => $count]), 'subtitle' => null];
    }

    public function emptyText(): ?string
    {
        return (string) __('auth::block.empty');
    }
}
