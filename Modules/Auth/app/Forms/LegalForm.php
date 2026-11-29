<?php

namespace Modules\Auth\Forms;

use App\Support\LegalDocuments;
use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Form;
use Bza\Form\Support\FormAction;
use Bza\Form\Support\Submission;
use Illuminate\Contracts\Auth\Authenticatable;
use Modules\Auth\Models\User;
use Modules\Auth\Support\LegalLinks;

/**
 * « Conditions et confidentialité », dans « Confidentialité » (décision 2026-11-29-consentements) : sans champ ni
 * bouton ; la version acceptée et sa date en sous-titre, les deux textes en liens.
 */
class LegalForm extends Form
{
    public static function name(): string
    {
        return 'auth.profile.legal';
    }

    public function fields(): array
    {
        return [];
    }

    public function navigationTitle(): string
    {
        return __('auth::mobile.profile.legal');
    }

    /** La version acceptée à l'inscription, et sa date ; sinon la version en vigueur. */
    public function subtitle(): string
    {
        $user = $this->user instanceof User ? $this->user : null;

        if ($user?->terms_accepted_at !== null) {
            return __('auth::form.legal.accepted', [
                'version' => (string) $user->terms_version,
                'date' => $user->terms_accepted_at->copy()->locale(app()->getLocale())->isoFormat('LL'),
            ]);
        }

        return __('auth::form.legal.version', ['version' => LegalDocuments::version()]);
    }

    public function submitLabel(): string
    {
        return __('auth::form.confirm');
    }

    public function hidesSubmit(): bool
    {
        return true;
    }

    /** @return list<FormAction> */
    public function afterSubmit(): array
    {
        return LegalLinks::actions();
    }

    /** Jamais envoyé (pas de bouton) ; l'app attend un envoi décrit pour afficher le formulaire. */
    public function submission(): Submission
    {
        return Submission::toRoute('api.v1.auth.me', SuccessAction::BACK, '');
    }

    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return $user !== null;
    }
}
