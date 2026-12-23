<?php

namespace Modules\Auth\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Modules\Auth\Contracts\MemberModeration;
use Modules\Auth\Models\User;

/**
 * Supprimer son compte, depuis le profil de l'app mobile
 * (`DELETE /api/v1/auth/me`) : un avertissement, puis la raison (obligatoire) ; un code part ensuite à l'e-mail
 * vérifié, sinon au numéro vérifié, et sa validation supprime le compte (décision 2026-11-27-confidentialite).
 */
class DeleteAccountForm extends Form
{
    public static function name(): string
    {
        return 'auth.profile.delete-account';
    }

    public function fields(): array
    {
        return [
            // La raison, obligatoire, gardée pour l'équipe (décision 2026-11-27-confidentialite).
            Field::textarea('reason')
                ->label(__('auth::form.delete_account.reason'))
                ->help(__('auth::form.delete_account.reason_help', ['app' => config('app.name')]))
                ->required(),
        ];
    }

    /**
     * Le titre de la page : le libellé du lien (décision 2026-11-28-profil-pages).
     */
    public function navigationTitle(): string
    {
        return __('auth::mobile.profile.deleteAccount');
    }

    /**
     * Ni titre ni sous-titre : la note porte l'avertissement entier (décision 2026-11-28-profil-pages), et ce que deviennent ses
     * réservations, s'il en a (contrat 2026-12-22-compte-vide-au-lieu-d-efface).
     */
    public function notice(): string
    {
        return implode(' ', [
            __('auth::form.delete_account.warning', ['days' => config('auth.account_deletion.grace_days')]),
            ...$this->bookings(),
            __('auth::form.delete_account.why'),
        ]);
    }

    /** @return list<string> */
    private function bookings(): array
    {
        if (! $this->user instanceof User || ! app()->bound(MemberModeration::class)) {
            return [];
        }
        ['cancelled' => $cancelled, 'kept' => $kept, 'visits' => $visits] = app(MemberModeration::class)->suspensionEffects($this->user);

        return array_values(array_filter([
            $cancelled === 0 ? null : trans_choice('auth::form.delete_account.cancelled', $cancelled, ['count' => $cancelled]),
            $kept === $visits ? null : trans_choice('auth::form.delete_account.kept', $kept - $visits, ['count' => $kept - $visits]),
            $visits === 0 ? null : trans_choice('auth::form.delete_account.kept_visits', $visits, ['count' => $visits]),
        ]));
    }

    /**
     * L'app envoie le formulaire à `api.v1.auth.me.destroy`
     * (décision 2026-11-17-formulaires-profil-generiques).
     */
    public function submission(): Submission
    {
        return Submission::toRoute('api.v1.auth.me.destroy', SuccessAction::SIGN_OUT, __('auth::mobile.auth.accountDeleted'), destructive: true);
    }

    public function submitLabel(): string
    {
        return __('auth::form.delete_account.submit');
    }
}
