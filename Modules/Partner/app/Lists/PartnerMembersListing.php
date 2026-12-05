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
use Modules\Partner\Forms\PartnerMemberForm;
use Modules\Partner\Models\Partner;

/**
 * Les membres d'un partenaire, en liste (décision 2026-12-05-page-partenaire-membres-historique-statistiques), ouverte
 * par « Membres » de sa page ; le partenaire en champ caché (`partner`). Pour ses comptes rattachés seulement ; un autre
 * compte : aucun membre.
 * - Une carte par compte : sa photo (sinon ses initiales), son nom, « Administrateur » en pastille ; elle ouvre son
 *   panneau, celui du fil : téléphone, e-mail, « Administrateur » et « Retirer du groupe » pour un administrateur
 *   (décision 2026-12-05-membres-panneau).
 * - Les administrateurs d'abord, puis par nom.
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
        $count = $partner->users()->count();

        return ['title' => trans_choice('partner::partner.member.members_count', $count, ['count' => $count])];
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
        $query->join('partner_user', 'partner_user.user_id', '=', 'users.id')
            ->where('partner_user.partner_id', $partner->getKey())
            ->select('users.*', 'partner_user.is_admin as partner_is_admin')
            ->orderByDesc('partner_user.is_admin')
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
            // Sa photo ronde, sinon ses initiales, comme le profil (décision 2026-12-05-membres-initiales).
            ->avatar(MediaUrl::onRequestHost($record->publicAvatarUrl('list')), (string) $record->initials);
        if ((bool) $record->getAttribute('partner_is_admin')) {
            $item->tag(__('partner::partner.fields.is_admin'), 'success');
        }
        // Toucher un membre ouvre son panneau, le même que dans le fil : sa photo, son téléphone, son e-mail, et pour un
        // administrateur « Administrateur » et « Retirer du groupe » (décision 2026-12-05-membres-panneau).
        $partner = $this->partner instanceof Partner ? $this->partner : null;

        return $partner === null
            ? $item->link('/members/'.$record->getKey())
            // Le formulaire servi `partner.member`, dans le panneau `form` (décision 2026-12-05-membre-formulaire-servi).
            : $item->tap((string) $record->full_name, panel: 'form', record: '/profile/'.PartnerMemberForm::name().'?record='.PartnerMemberForm::record($partner, $record));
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
