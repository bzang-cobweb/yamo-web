<?php

namespace Modules\Partner\Lists;

use App\Support\MediaUrl;
use Bza\Form\Support\Listing;
use Bza\Form\Support\ListItem;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Auth\Models\User;
use Modules\Partner\Forms\PartnerInvitationAnswerForm;
use Modules\Partner\Models\PartnerInvitation;

/**
 * « Invitations reçues » : une liste, avec sa recherche (décision 2026-12-14-invitations-recues-liste), à la place du
 * sous-menu `invitations.received` (gardé pour les liens déjà envoyés). Les invitations ouvertes reçues par le compte, la
 * plus ancienne d'abord ; leur nombre en tête. Une carte par invitation : le logo du partenaire, son nom, « Invitée par
 * … », « Expire le … » ; elle ouvre son panneau « Invitation reçue » (décision 2026-12-13-invitation-recue-formulaire).
 */
class ReceivedInvitationsListing extends Listing
{
    public static function name(): string
    {
        return 'partner.invitations.received';
    }

    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return $user instanceof User;
    }

    public function title(): string
    {
        return (string) __('partner::partner.invitation.received');
    }

    public function emptyText(): string
    {
        return (string) __('partner::partner.invitation.received_none');
    }

    public function searchPlaceholder(): ?string
    {
        return __('partner::partner.invitation.received_search');
    }

    /** En tête : leur nombre, recherche comprise ; aucune : le texte de la liste vide suffit. */
    public function headingFor(array $filters, ?string $search = null): ?array
    {
        $count = $this->countFor($search, $filters);

        return $count === 0 ? null : ['title' => trans_choice('partner::partner.invitation.received_count', $count, ['count' => $count])];
    }

    /** Le nom du partenaire, dans toutes ses langues. */
    protected function search(Builder $query, string $term): void
    {
        // Groupé : sinon le « OU » du nom s'ajouterait à la condition qui relie le partenaire à l'invitation.
        $query->orWhereHas('partner', fn (Builder $partner) => $partner->where(fn (Builder $name) => $this->orWhereContains($name, ['name'], $term)));
    }

    /** @return Builder<PartnerInvitation> */
    public function query(): Builder
    {
        return PartnerInvitation::query()->open()->with(['partner', 'inviter'])->whereHas('partner')
            ->where('user_id', (int) $this->user?->getAuthIdentifier())
            ->orderBy('id');
    }

    public function item(Model $record): ListItem
    {
        /** @var PartnerInvitation $record */
        $locale = app()->getLocale();
        $by = $record->inviter === null ? null : (string) __('partner::partner.invitation.invited_by', ['name' => (string) $record->inviter->full_name]);
        $expires = (string) __('partner::partner.invitation.expires_on', ['date' => $record->expires_at->copy()->locale($locale)->isoFormat('ll')]);

        return ListItem::make($record->getKey(), (string) $record->partner->getTranslation('name', $locale), implode("\n", array_filter([$by, $expires])))
            ->image(MediaUrl::onRequestHost($record->partner->logoUrl('list')))
            ->imageSide()
            // Son panneau « Invitation reçue », à sa hauteur.
            ->tap((string) __('partner::partner.invitation.join_title'), form: PartnerInvitationAnswerForm::name(), record: $record->getKey(), opensIn: 'sheet');
    }
}
