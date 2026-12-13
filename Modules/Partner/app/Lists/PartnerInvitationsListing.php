<?php

namespace Modules\Partner\Lists;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Listing;
use Bza\Form\Support\ListItem;
use Bza\Form\Support\Submission;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Models\User;
use Modules\Partner\Forms\PartnerInvitationForm;
use Modules\Partner\Forms\PartnerInviteForm;
use Modules\Partner\Models\Partner;
use Modules\Partner\Models\PartnerInvitation;

/**
 * « Invitations en attente » d'un partenaire (décision 2026-12-05-invitations-partenaire), pour ses administrateurs ;
 * le partenaire en champ caché (`partner`), un autre compte : aucune. Une carte par invitation ouverte : le contact
 * saisi, en entier, jamais un nom, sans pastille (décision 2026-12-13-invitations-contact-entier), et son expiration ; elle ouvre son panneau (« Annuler l'invitation »).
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
    /**
     * En tête : leur nombre, recherche comprise, comme « 2 membres » (décision 2026-12-13-invitations-nombre) ; aucune :
     * le texte de la liste vide suffit.
     */
    public function headingFor(array $filters, ?string $search = null): ?array
    {
        if ($this->chosen($filters) === null) {
            return null;
        }
        $count = $this->countFor($search, $filters);

        return $count === 0 ? null : ['title' => trans_choice('partner::partner.invitation.pending_heading', $count, ['count' => $count])];
    }

    /**
     * « Inviter un membre », sous la recherche, avec une icône, son formulaire `partner.invite` en panneau (décisions
     * 2026-12-14-bloc-invitations et 2026-12-14-inviter-sous-la-recherche).
     */
    public function createFor(array $filters): ?array
    {
        $partner = $this->chosen($filters);

        return $partner === null ? null : [
            'label' => (string) __('partner::partner.invitation.invite'),
            'form' => PartnerInviteForm::name(),
            'record' => (string) $partner->getKey(),
            'icon' => ['ios' => 'person.badge.plus', 'android' => 'person_add'],
        ];
    }

    /** « Rechercher un e-mail ou un téléphone » (décision 2026-12-13-invitations-recherche). */
    public function searchPlaceholder(): ?string
    {
        return __('partner::partner.invitation.search');
    }

    /**
     * Le contact saisi : l'e-mail, ou le téléphone, enregistré au format international sans espace ; « 6 70 00 » le
     * trouve aussi, ses espaces retirés (décision 2026-12-13-invitations-recherche).
     */
    protected function search(Builder $query, string $term): void
    {
        $this->orWhereContains($query, ['contact'], $term);
        $digits = preg_replace('/\D+/', '', $term) ?? '';
        if ($digits !== '' && $digits !== $term) {
            $this->orWhereContains($query, ['contact'], $digits);
        }
    }

    public function query(): Builder
    {
        return PartnerInvitation::query()->open()->with('inviter')->latest('id');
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

        // Qui l'a envoyée, pour savoir à qui demander avant d'annuler (décision 2026-12-13-invitation-invitee-par) ;
        // son compte supprimé : rien.
        $by = $record->inviter === null ? null : (string) __('partner::partner.invitation.invited_by', ['name' => (string) $record->inviter->full_name]);

        // Le contact en entier, qui l'a envoyée, sa date d'expiration ; pas de pastille, elles sont toutes en attente
        // (décision 2026-12-13-invitations-contact-entier).
        return ListItem::make($record->getKey(), $record->displayContact(), implode("\n", array_filter([$by, $expires])))
            // « Annuler l'invitation » sur la carte, un lien rouge avec son icône, après confirmation (décision
            // 2026-12-13-annuler-invitation-sur-la-carte).
            ->action(__('partner::partner.invitation.cancel'), 'destructive', confirm: __('partner::partner.invitation.cancel_confirm'), submission: Submission::toRoute(
                'api.v1.partners.invitations.destroy',
                SuccessAction::BACK,
                __('partner::partner.invitation.cancelled'),
                destructive: true,
                parameters: ['partner' => $record->partner_id, 'invitation' => $record->getKey()],
            ), icon: ['ios' => 'xmark.circle', 'android' => 'cancel'])
            ->tap($record->displayContact(), panel: 'form', record: '/profile/'.PartnerInvitationForm::name().'?record='.PartnerInvitationForm::record($record));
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
