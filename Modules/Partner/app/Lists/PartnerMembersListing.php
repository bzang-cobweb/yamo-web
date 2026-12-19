<?php

namespace Modules\Partner\Lists;

use App\Support\MediaUrl;
use Bza\Form\Support\AppScreen;
use Bza\Form\Support\Field;
use Bza\Form\Support\Listing;
use Bza\Form\Support\ListItem;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Models\User;
use Modules\Partner\Forms\PartnerInviteForm;
use Modules\Partner\Forms\PartnerLeaveForm;
use Modules\Partner\Forms\PartnerMemberForm;
use Modules\Partner\Models\Partner;
use Modules\Partner\Models\PartnerInvitation;

/**
 * Les membres d'un partenaire, en liste (décision 2026-12-05-page-partenaire-membres-historique-statistiques), ouverte
 * par « Membres » de sa page ; le partenaire en champ caché (`partner`). Pour ses comptes rattachés seulement ; un autre
 * compte : aucun membre.
 * - Une carte par compte : sa photo (sinon ses initiales), son nom, « Administrateur » en pastille ; elle ouvre son
 *   panneau, celui du fil : téléphone, e-mail, « Administrateur » et « Retirer membre » pour un administrateur
 *   (décision 2026-12-05-membres-panneau).
 * - Les administrateurs d'abord, puis par nom.
 * - Pour un administrateur, sous la recherche, « Invitations en attente » (leur liste), et le menu ⋮ : « Inviter un
 *   membre » (décision 2026-12-17-membres-invitations-sous-la-recherche) ; pour tout compte rattaché, « Quitter le
 *   partenaire » (décision 2026-12-17-quitter-le-partenaire).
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

    /** Sous le titre de la barre, le nom du partenaire (décision 2026-12-17-membres-nom-du-partenaire). */
    public function subtitleFor(array $filters): ?string
    {
        $name = trim((string) $this->chosen($filters)?->getTranslation('name', app()->getLocale()));

        return $name === '' ? null : $name;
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
     * Pour un administrateur, sous la recherche : « Invitations en attente », une boîte d'envoi et leur nombre en
     * pastille ; il ouvre leur liste. Aucune invitation ouverte : aucun lien (décision
     * 2026-12-17-membres-invitations-sous-la-recherche).
     */
    public function topLinkFor(array $filters): ?array
    {
        $partner = $this->managed($filters);
        $count = $partner === null ? 0 : PartnerInvitation::query()->open()->where('partner_id', $partner->getKey())->count();
        if ($partner === null || $count === 0) {
            return null;
        }

        return [
            // Le nombre est dans la pastille, pas dans le libellé, comme « Invitations reçues ».
            'label' => (string) __('partner::partner.invitation.pending'),
            'link' => '/lists/'.PartnerInvitationsListing::name(),
            'icon' => ['ios' => 'tray.and.arrow.up', 'android' => 'outbox'],
            'count' => $count,
            'list' => PartnerInvitationsListing::name(),
            'filter' => PartnerInvitationsListing::filterFor($partner),
            // Dans un panneau par-dessus « Membres » (décision 2026-12-17-invitations-en-panneau).
            'opens_in' => 'sheet',
        ];
    }

    /**
     * Le menu ⋮ : pour un administrateur, « Inviter un membre » ; pour tout compte rattaché, « Quitter le partenaire » en
     * rouge (décision 2026-12-17-quitter-le-partenaire) ; chacun son formulaire en panneau.
     */
    public function headerActionsFor(array $filters): array
    {
        $partner = $this->chosen($filters);
        if ($partner === null) {
            return [];
        }
        $managed = $this->managed($filters);

        return array_values(array_filter([
            $managed === null ? null : $this->headerAction(__('partner::partner.invitation.invite'), form: PartnerInviteForm::name(), record: $partner->getKey()),
            $this->headerAction(__('partner::partner.member.leave_title'), 'destructive', form: PartnerLeaveForm::name(), record: $partner->getKey()),
        ]));
    }

    /**
     * Le partenaire des filtres, si le compte l'administre (`manageMembers`).
     *
     * @param  array<string, mixed>  $filters
     */
    private function managed(array $filters): ?Partner
    {
        $partner = $this->chosen($filters);

        return $partner !== null && $this->user instanceof User && Gate::forUser($this->user)->allows('manageMembers', $partner) ? $partner : null;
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
            ->select('users.*', 'partner_users.is_admin as partner_is_admin', 'partner_users.created_at as partner_joined_at')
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
        // Sous son nom, depuis quand il est membre (décision 2026-12-14-membres-depuis).
        $item = ListItem::make($record->getKey(), (string) $record->full_name, Partner::memberSince($record->getAttribute('partner_joined_at')))
            // Sa photo ronde, sinon l'icône d'utilisateur, comme le profil (décision 2026-12-13-membres-partenaire-icone).
            ->avatar(MediaUrl::onRequestHost($record->publicAvatarUrl('list')), '');
        if ((bool) $record->getAttribute('partner_is_admin')) {
            // En bas, sous la date (décision 2026-12-14-pastille-administrateur-en-bas).
            $item->tag(__('partner::partner.fields.is_admin'), 'success')->tagBottom();
        }
        // Toucher un membre ouvre son panneau, le même que dans le fil : sa photo, son téléphone, son e-mail, et pour un
        // administrateur « Administrateur » et « Retirer membre » (décision 2026-12-05-membres-panneau).
        $partner = $this->partner instanceof Partner ? $this->partner : null;

        return $partner === null
            ? $item->link('/members/'.$record->getKey())
            // Le formulaire servi `partner.member`, dans le panneau `form` (décision 2026-12-05-membre-formulaire-servi) ;
            // sans libellé, le panneau n'a pas de titre (décision 2026-12-13-panneau-sans-titre).
            : $item->tap('', panel: 'form', record: AppScreen::form(PartnerMemberForm::name(), PartnerMemberForm::record($partner, $record)));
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
