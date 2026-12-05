<?php

namespace Modules\Partner\Lists;

use Bza\Form\Support\Field;
use Bza\Form\Support\Listing;
use Bza\Form\Support\ListItem;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Models\User;
use Modules\Partner\Forms\PartnerInvitationForm;
use Modules\Partner\Models\Partner;
use Modules\Partner\Models\PartnerInvitation;

/**
 * « Invitations en attente » d'un partenaire (décision 2026-12-05-invitations-partenaire), pour ses administrateurs ;
 * le partenaire en champ caché (`partner`), un autre compte : aucune. Une carte par invitation ouverte : le contact
 * saisi, masqué, jamais un nom, et son expiration ; elle ouvre son panneau (« Annuler l'invitation »).
 */
class PartnerInvitationsListing extends Listing
{
    public const PARTNER = 'partner';

    private Partner|false|null $partner = false;

    public static function name(): string
    {
        return 'partner.invitations';
    }

    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return $user instanceof User;
    }

    public function title(): string
    {
        return (string) __('partner::partner.invitation.pending');
    }

    public function emptyText(): string
    {
        return (string) __('partner::partner.invitation.none');
    }

    /** @return list<Field> */
    public function filters(): array
    {
        return [Field::hidden(self::PARTNER)];
    }

    /** @return Builder<PartnerInvitation> */
    public function query(): Builder
    {
        return PartnerInvitation::query()->open()->latest('id');
    }

    protected function constrain(Builder $query, array $filters): void
    {
        $partner = $this->chosen($filters);
        if ($partner === null) {
            $query->whereRaw('1 = 0');

            return;
        }
        $query->where('partner_id', $partner->getKey());
    }

    public function item(Model $record): ListItem
    {
        /** @var PartnerInvitation $record */
        $expires = (string) __('partner::partner.invitation.expires_on', ['date' => $record->expires_at->copy()->locale(app()->getLocale())->isoFormat('ll')]);
        ['label' => $label, 'tone' => $tone] = $record->statusTag();

        return ListItem::make($record->getKey(), $record->maskedContact(), $expires)
            ->tag($label, $tone)
            ->tap($record->maskedContact(), panel: 'form', record: '/profile/'.PartnerInvitationForm::name().'?record='.PartnerInvitationForm::record($record));
    }

    /** Le filtre d'un lien : les invitations de `$partner`. */
    public static function filterFor(Partner $partner): array
    {
        return [self::PARTNER => (string) $partner->getKey()];
    }

    /**
     * Le partenaire des filtres, si le compte l'administre.
     *
     * @param  array<string, mixed>  $filters
     */
    private function chosen(array $filters): ?Partner
    {
        if ($this->partner !== false) {
            return $this->partner;
        }
        $key = $filters[self::PARTNER] ?? null;
        $partner = is_string($key) && ctype_digit($key) ? Partner::query()->find((int) $key) : null;

        return $this->partner = $partner !== null && $this->user instanceof User && Gate::forUser($this->user)->allows('manageMembers', $partner) ? $partner : null;
    }
}
