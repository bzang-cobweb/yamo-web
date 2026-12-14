<?php

namespace Modules\Partner\Forms;

use App\Support\MediaUrl;
use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Form;
use Bza\Form\Support\FormAction;
use Bza\Form\Support\Submission;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Models\User;
use Modules\Auth\Support\PhoneNumbers;
use Modules\Partner\Models\Partner;

/**
 * Un membre d'un partenaire, servi en formulaire dans un panneau (décision 2026-12-05-membre-formulaire-servi), ouvert
 * depuis la liste des membres et depuis le panneau « Membres » de son fil ; l'enregistrement « 12.5 » (le partenaire,
 * puis le compte). Pour les comptes rattachés au partenaire ; sinon 404.
 * - En tête : sa photo ronde (sinon ses initiales), bordée de vert s'il est en ligne, et son nom.
 * - Son téléphone et son e-mail, en entier, qui ouvrent l'appel et l'e-mail (entre comptes d'un même partenaire,
 *   décision 2026-12-13-membre-coordonnees-entieres).
 * - Pour un administrateur qui regarde un autre compte : « Attribuer rôle administrateur » ou « Retirer rôle administrateur »,
 *   enregistré aussitôt, puis « Retirer membre », en rouge, après confirmation.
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

    /** Ouvert depuis le fil du partenaire : sans « Attribuer / Retirer rôle administrateur » ni « Retirer membre ». */
    public static function threadLink(Partner $partner, User $member): string
    {
        return '/profile/'.PartnerMemberCardForm::name().'?record='.self::record($partner, $member);
    }

    /** Les actions d'un administrateur sur un autre compte : oui, ici ; pas dans le fil. */
    protected function withActions(): bool
    {
        return true;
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

    /** Pas de champ : son téléphone et son e-mail sont des liens, sous l'en-tête (`afterSubmit`). */
    public function fields(): array
    {
        return [];
    }

    /** Pas de titre dans la barre du panneau : son nom est sous sa photo (décision 2026-12-13-panneau-sans-titre). */
    public function title(): string
    {
        return '';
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
        return Partner::memberSince($this->member?->getRelationValue('pivot')?->getAttribute('created_at'));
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
        // Son téléphone et son e-mail, en entier, sans libellé ; ils ouvrent l'appel et l'e-mail (décision
        // 2026-12-13-membre-coordonnees-entieres).
        if ($member->phone !== null && $member->phone !== '') {
            $phone = PhoneNumbers::international($member->phone);
            $actions[] = FormAction::link($phone)->key('phone')->url('tel:'.preg_replace('/\s+/', '', $phone));
        }
        if ($member->email !== null && $member->email !== '') {
            $actions[] = FormAction::link((string) $member->email)->key('email')->url('mailto:'.$member->email);
        }

        // Un administrateur gère les autres comptes, pas le sien (décisions 2026-11-27-membre-administrateur et
        // 2026-11-27-membre-retirer) ; jamais depuis le fil (`PartnerMemberCardForm`).
        if (! $this->withActions() || ! $this->user instanceof User || $member->is($this->user) || Gate::forUser($this->user)->denies('manageMembers', $partner)) {
            return $actions;
        }
        $parameters = ['partner' => $partner->getKey(), 'user' => $member->getKey()];
        $admin = $partner->hasAdmin($member->getKey());
        // Un lien, comme « Retirer membre », pas un bouton (décision 2026-12-13-membre-administrateur-en-lien).
        $actions[] = FormAction::link($admin ? __('partner::partner.member.unmake_admin') : __('partner::partner.member.make_admin'))
            ->key('admin')
            // En rouge, l'un comme l'autre (décision 2026-12-13-membre-administrateur-en-lien).
            ->destructive()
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
