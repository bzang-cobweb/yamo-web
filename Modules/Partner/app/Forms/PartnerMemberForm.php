<?php

namespace Modules\Partner\Forms;

use App\Support\MediaUrl;
use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\FormAction;
use Bza\Form\Support\Submission;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Models\User;
use Modules\Auth\Support\Masks;
use Modules\Partner\Models\Partner;

/**
 * Un membre d'un partenaire, servi en formulaire dans un panneau (décision 2026-12-05-membre-formulaire-servi), ouvert
 * depuis la liste des membres et depuis le panneau « Membres » de son fil ; l'enregistrement « 12.5 » (le partenaire,
 * puis le compte). Pour les comptes rattachés au partenaire ; sinon 404.
 * - En tête : sa photo ronde (sinon ses initiales), bordée de vert s'il est en ligne, et son nom.
 * - Son téléphone et son e-mail, masqués, en champs à lire seulement (entre comptes d'un même partenaire, décisions
 *   2026-11-27-partenaire-membre-panneau et 2026-12-05-membre-coordonnees-lecture-seule).
 * - Pour un administrateur qui regarde un autre compte : « Faire administrateur » ou « Retirer l'administrateur »,
 *   enregistré aussitôt, puis « Retirer du groupe », en rouge, après confirmation.
 * Pas de bouton d'envoi.
 */
class PartnerMemberForm extends Form
{
    private ?Partner $partner = null;

    private ?User $member = null;

    public static function name(): string
    {
        return 'partner.member';
    }

    /** L'enregistrement qui ouvre le membre `$member` de `$partner`. */
    public static function record(Partner $partner, User|int|string $member): string
    {
        return $partner->getKey().'.'.($member instanceof User ? $member->getKey() : $member);
    }

    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return $user instanceof User;
    }

    /** « 12.5 » : un compte rattaché au partenaire, lu par un compte qui l'est aussi ; sinon 404. */
    public function forRecord(string $key): static
    {
        [$partnerKey, $memberKey] = array_pad(explode('.', $key, 2), 2, null);
        $partner = ctype_digit((string) $partnerKey) ? Partner::query()->find((int) $partnerKey) : null;
        if ($partner === null || ! $this->user instanceof User || Gate::forUser($this->user)->denies('space', $partner)) {
            abort(404);
        }
        $member = ctype_digit((string) $memberKey) ? $partner->users()->whereKey((int) $memberKey)->first() : null;
        if (! $member instanceof User) {
            abort(404);
        }
        $this->partner = $partner;
        $this->member = $member;

        return $this;
    }

    /**
     * Son téléphone et son e-mail, masqués, en lecture seule : à lire, sans ouvrir l'appel ni l'e-mail (décision
     * 2026-12-05-membre-coordonnees-lecture-seule) ; sans l'un ou l'autre, pas de champ.
     */
    public function fields(): array
    {
        $member = $this->member;
        if ($member === null) {
            return [];
        }

        return array_values(array_filter([
            $member->phone !== null && $member->phone !== ''
                ? Field::text('phone')->label(__('partner::mobile.partners.phone'))->default(Masks::phone($member->phone))->readonly()
                : null,
            $member->email !== null && $member->email !== ''
                ? Field::text('email')->label(__('partner::mobile.partners.email'))->default(Masks::email($member->email))->readonly()
                : null,
        ]));
    }

    /** Son nom, dans la barre du panneau. */
    public function title(): string
    {
        return (string) $this->member?->full_name;
    }

    public function titleAlign(): string
    {
        return 'center';
    }

    /** À la hauteur de son contenu, comme avant. */
    public function fitsContent(): bool
    {
        return true;
    }

    public function hidesSubmit(): bool
    {
        return true;
    }

    public function submitLabel(): string
    {
        return '';
    }

    /** Jamais envoyé (pas de bouton) ; l'app attend un envoi décrit pour afficher le formulaire. */
    public function submission(): Submission
    {
        return Submission::toRoute('api.v1.auth.me', SuccessAction::BACK, '');
    }

    public function avatar(): ?array
    {
        $member = $this->member;

        return $member === null ? null : [
            'name' => (string) $member->full_name,
            // Sans photo : l'icône d'utilisateur (décision 2026-12-13-membres-partenaire-icone).
            'initials' => '',
            'photo' => MediaUrl::onRequestHost($member->publicAvatarUrl('list')),
            'online' => (bool) $member->is_online,
            // « Membre depuis décembre 2026 » : son arrivée dans le partenaire (décision 2026-12-05-avatar-sous-titre).
            'subtitle' => $this->since(),
        ];
    }

    /** « Membre depuis décembre 2026 », la date de son rattachement au partenaire ; `null` sans date. */
    private function since(): ?string
    {
        $joined = $this->member?->getRelationValue('pivot')?->getAttribute('created_at');
        if ($joined === null) {
            return null;
        }
        $locale = app()->getLocale();

        return (string) __('partner::partner.member.since', ['date' => Carbon::parse($joined)->locale($locale)->isoFormat('MMMM YYYY')]);
    }

    /** @return list<FormAction> */
    public function afterSubmit(): array
    {
        $member = $this->member;
        $partner = $this->partner;
        if ($member === null || $partner === null) {
            return [];
        }

        $actions = [];
        // Un administrateur gère les autres comptes, pas le sien (décisions 2026-11-27-membre-administrateur et
        // 2026-11-27-membre-retirer).
        if (! $this->user instanceof User || $member->is($this->user) || Gate::forUser($this->user)->denies('manageMembers', $partner)) {
            return $actions;
        }
        $parameters = ['partner' => $partner->getKey(), 'user' => $member->getKey()];
        $admin = $partner->hasAdmin($member->getKey());
        $actions[] = FormAction::button($admin ? __('partner::partner.member.unmake_admin') : __('partner::partner.member.make_admin'))
            ->key('admin')
            ->spaced()
            ->submission(Submission::toRoute('api.v1.partners.members.update', SuccessAction::RELOAD, $admin ? __('partner::partner.member.admin_unmade') : __('partner::partner.member.admin_made'), parameters: $parameters))
            ->body(['is_admin' => ! $admin]);
        $actions[] = FormAction::link(__('partner::mobile.partners.member_remove'))
            ->key('remove')
            ->confirm(__('partner::mobile.partners.member_remove_confirm'))
            ->destructive()
            ->submission(Submission::toRoute('api.v1.partners.members.destroy', SuccessAction::BACK, __('partner::mobile.partners.member_removed'), destructive: true, parameters: $parameters));

        return $actions;
    }
}
