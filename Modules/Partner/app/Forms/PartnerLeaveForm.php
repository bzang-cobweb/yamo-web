<?php

namespace Modules\Partner\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Support\Facades\Gate;
use Modules\Partner\Models\Partner;

/**
 * « Quitter le partenaire » depuis le menu ⋮ de « Membres », dans un panneau à la hauteur de son contenu (décision
 * 2026-12-17-quitter-le-partenaire) : `?record={partenaire}` ; son nom, ce qui change, puis « Quitter » en rouge, envoyé à
 * `DELETE /api/v1/partners/{partner}/membership`, puis retour au profil (sa page lui est fermée). Pour tout compte rattaché ; le dernier
 * administrateur lit pourquoi il ne peut pas partir, sans bouton.
 */
final class PartnerLeaveForm extends Form
{
    private ?Partner $partner = null;

    public static function name(): string
    {
        return 'partner.leave';
    }

    public function forRecord(string $key): static
    {
        abort_unless(ctype_digit($key), 404);
        $partner = Partner::query()->find((int) $key) ?? abort(404);
        Gate::forUser($this->user)->authorize('space', $partner);
        $this->partner = $partner;

        return $this;
    }

    public function fields(): array
    {
        return [];
    }

    /** Le dernier administrateur : il ne peut pas partir (la même règle que `PartnerService::leave()`). */
    private function lastAdmin(): bool
    {
        $userId = $this->user?->getAuthIdentifier();
        if ($this->partner === null || ! $this->partner->hasAdmin($userId)) {
            return false;
        }

        return $this->partner->users()->wherePivot('is_admin', true)->whereKeyNot($userId)->doesntExist();
    }

    /** Dans la barre du panneau : « Quitter le partenaire ». */
    public function navigationTitle(): string
    {
        return (string) __('partner::partner.member.leave_title');
    }

    /** Son nom, sous le titre de la barre (décision 2026-12-18-partenaire-nom-sous-la-barre). */
    public function navigationSubtitle(): ?string
    {
        $name = trim((string) $this->partner?->getTranslation('name', app()->getLocale()));

        return $name === '' ? null : $name;
    }

    /** Ce qui change ; le dernier administrateur, pourquoi il ne peut pas partir et que faire. */
    public function description(): ?string
    {
        return (string) __($this->lastAdmin() ? 'partner::partner.member.leave_last_admin' : 'partner::partner.member.leave_text');
    }

    public function fitsContent(): bool
    {
        return true;
    }

    public function hidesSubmit(): bool
    {
        return $this->lastAdmin();
    }

    public function submitLabel(): string
    {
        return (string) __('partner::partner.member.leave');
    }

    public function submission(): ?Submission
    {
        return $this->partner === null || $this->lastAdmin() ? null : Submission::toRoute('api.v1.partners.leave', SuccessAction::PROFILE, (string) __('partner::partner.member.left'), true, ['partner' => $this->partner->getKey()]);
    }
}
