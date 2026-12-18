<?php

namespace Modules\Partner\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Support\Facades\Gate;
use Modules\Partner\Models\Partner;

/**
 * « Supprimer le partenaire » depuis sa page, dans un panneau à la hauteur de son contenu, comme pour une offre ou un pack
 * (décision 2026-12-16-supprimer-partenaire-dans-le-contenu) : `?record={partenaire}` ; son nom, ce qui disparaît, puis
 * « Supprimer » en rouge, envoyé à `DELETE /api/v1/partners/{partner}` (en corbeille), puis retour à « Mes partenaires ».
 * Pour un administrateur.
 */
final class PartnerDeleteForm extends Form
{
    private ?Partner $partner = null;

    public static function name(): string
    {
        return 'partner.delete';
    }

    public function forRecord(string $key): static
    {
        abort_unless(ctype_digit($key), 404);
        $partner = Partner::query()->find((int) $key) ?? abort(404);
        Gate::forUser($this->user)->authorize('delete', $partner);
        $this->partner = $partner;

        return $this;
    }

    public function fields(): array
    {
        return [];
    }

    /** Dans la barre du panneau : « Supprimer le partenaire ». */
    public function navigationTitle(): string
    {
        return (string) __('partner::partner.member.remove_title');
    }

    /** Son nom, sous le titre de la barre (décision 2026-12-18-partenaire-nom-sous-la-barre). */
    public function navigationSubtitle(): ?string
    {
        $name = trim((string) $this->partner?->getTranslation('name', app()->getLocale()));

        return $name === '' ? null : $name;
    }

    /** Ce qui disparaît, et que seul le support peut le restaurer. */
    public function description(): ?string
    {
        return (string) __('partner::partner.member.remove_text');
    }

    public function fitsContent(): bool
    {
        return true;
    }

    public function submitLabel(): string
    {
        return (string) __('partner::partner.member.remove');
    }

    public function submission(): ?Submission
    {
        return $this->partner === null ? null : Submission::toRoute('api.v1.partners.destroy', SuccessAction::BACK, (string) __('partner::partner.member.removed'), true, ['partner' => $this->partner->getKey()]);
    }
}
