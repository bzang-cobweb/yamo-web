<?php

namespace Modules\Partner\Lists;

use App\Support\MediaUrl;
use Bza\Form\Support\Field;
use Bza\Form\Support\Listing;
use Bza\Form\Support\ListItem;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Models\User;
use Modules\Partner\Forms\PartnerInviteForm;
use Modules\Partner\Forms\PartnerMemberForm;
use Modules\Partner\Models\Partner;

/**
 * Les membres d'un partenaire, en liste (décision 2026-12-05-page-partenaire-membres-historique-statistiques), ouverte
 * par « Membres » de sa page ; le partenaire en champ caché (`partner`). Pour ses comptes rattachés seulement ; un autre
 * compte : aucun membre.
 * - Une carte par compte : sa photo (sinon ses initiales), son nom, « Administrateur » en pastille ; elle ouvre son
 *   panneau, celui du fil : téléphone, e-mail, « Administrateur » et « Retirer membre » pour un administrateur
 *   (décision 2026-12-05-membres-panneau).
 * - Les administrateurs d'abord, puis par nom.
 * - Pour un administrateur, le menu ⋮ : « Inviter un membre » et « Invitations en attente » (décision
 *   2026-12-05-invitations-partenaire).
 */
class PartnerMembersListing extends Listing
{
    /** Le champ caché du partenaire. */
    public const PARTNER = 'partner';

    /** Le partenaire choisi, lu une fois. */
    private Partner|false|null $partner = false;

    public static function name(): string
    {
        return 'partner.members';
    }

    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return $user instanceof User;
    }

    public function title(): string
    {
        return __('partner::partner.member.members');
    }

    public function searchPlaceholder(): ?string
    {
        return __('partner::mobile.partners.members_search');
    }

    public function emptyText(): string
    {
        return __('partner::mobile.partners.members_none');
    }

    /** @return list<Field> */
    public function filters(): array
    {
        return [Field::hidden(self::PARTNER)];
    }

    /** En tête : le nombre de membres. */
    public function headingFor(array $filters, ?string $search = null): ?array
    {
        $partner = $this->chosen($filters);
        if ($partner === null) {
            return null;
        }
        // Recherche comprise, comme toutes les listes (demande du 2026-12-10).
        $count = $this->countFor($search, $filters);

        return ['title' => trans_choice('partner::partner.member.members_count', $count, ['count' => $count])];
    }

    /**
     * Pour un administrateur : « Inviter un membre » (le formulaire `partner.invite`, en panneau) et « Invitations en
     * attente » (la liste `partner.invitations`, en panneau) (décision 2026-12-05-invitations-partenaire).
     */
    public function headerActionsFor(array $filters): array
    {
        $partner = $this->chosen($filters);
        if ($partner === null || ! $this->user instanceof User || Gate::forUser($this->user)->denies('manageMembers', $partner)) {
            return [];
        }

        return [
            $this->headerAction(__('partner::partner.invitation.invite'), form: PartnerInviteForm::name(), record: $partner->getKey()),
            $this->headerAction(__('partner::partner.invitation.pending'), list: PartnerInvitationsListing::name(), filter: PartnerInvitationsListing::filterFor($partner)),
        ];
    }

    /**
     * @return Builder<User>
     */
    public function query(): Builder
    {
        return User::query();
    }

    /** Toujours : les comptes du partenaire choisi, si le compte lui est rattaché ; sinon aucun. */
    protected function constrain(Builder $query, array $filters): void
    {
        $partner = $this->chosen($filters);
        if ($partner === null) {
            $query->whereRaw('1 = 0');

            return;
        }
        $query->join(Partner::MEMBERS_TABLE, 'partner_users.user_id', '=', 'users.id')
            ->where('partner_users.partner_id', $partner->getKey())
            ->select('users.*', 'partner_users.is_admin as partner_is_admin')
            ->orderByDesc('partner_users.is_admin')
            ->orderBy('users.first_name')
            ->orderBy('users.id');
    }

    protected function search(Builder $query, string $term): void
    {
        $this->orWhereContains($query, ['users.first_name', 'users.last_name', 'users.name'], $term);
    }

    public function item(Model $record): ListItem
    {
        /** @var User $record */
        $item = ListItem::make($record->getKey(), (string) $record->full_name, null)
            // Sa photo ronde, sinon l'icône d'utilisateur, comme le profil (décision 2026-12-13-membres-partenaire-icone).
            ->avatar(MediaUrl::onRequestHost($record->publicAvatarUrl('list')), '');
        if ((bool) $record->getAttribute('partner_is_admin')) {
            // Flottante, en haut à droite de la carte (décision 2026-12-13-pastille-en-haut-a-droite).
            $item->tag(__('partner::partner.fields.is_admin'), 'success')->tagTopRight();
        }
        // Toucher un membre ouvre son panneau, le même que dans le fil : sa photo, son téléphone, son e-mail, et pour un
        // administrateur « Administrateur » et « Retirer membre » (décision 2026-12-05-membres-panneau).
        $partner = $this->partner instanceof Partner ? $this->partner : null;

        return $partner === null
            ? $item->link('/members/'.$record->getKey())
            // Le formulaire servi `partner.member`, dans le panneau `form` (décision 2026-12-05-membre-formulaire-servi) ;
            // sans libellé, le panneau n'a pas de titre (décision 2026-12-13-panneau-sans-titre).
            : $item->tap('', panel: 'form', record: '/profile/'.PartnerMemberForm::name().'?record='.PartnerMemberForm::record($partner, $record));
    }

    /** Le filtre d'un lien : la liste des membres de `$partner`. */
    public static function filterFor(Partner $partner): array
    {
        return [self::PARTNER => (string) $partner->getKey()];
    }

    /**
     * Le partenaire des filtres, si le compte lui est rattaché.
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

        return $this->partner = $partner !== null && $this->user instanceof User && Gate::forUser($this->user)->allows('space', $partner) ? $partner : null;
    }
}
