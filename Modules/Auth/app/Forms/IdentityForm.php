<?php

namespace Modules\Auth\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Modules\Auth\Enums\IdentityDocumentType;
use Modules\Auth\Models\User;
use Modules\Auth\Services\IdentityDocumentService;
use Modules\Location\Models\Country;
use Modules\Location\Support\CurrentCountry;

/**
 * « S'identifier », depuis le menu du profil (décision 2026-11-25-identification) : le compte envoie une pièce
 * d'identité (photo ou PDF) ; l'équipe la regarde au back-office et remplit sa date d'identification. La note dit où
 * en est le compte : à envoyer, en cours de vérification, identifié depuis le…
 *
 * Avant les photos : le pays qui a délivré la pièce (tous les pays, même inactifs ; `users.country_id` n'en dépend
 * pas) et son type, en liste (décisions 2026-11-27-identite-pays-et-type-de-piece et 2026-11-28-profil-pages).
 */
class IdentityForm extends Form
{
    public static function name(): string
    {
        return 'auth.identity';
    }

    public function fields(): array
    {
        $user = $this->user instanceof User ? $this->user : null;
        // Le pays déjà choisi, sinon celui du compte, sinon le pays courant.
        $country = $user?->identity_country_id ?? $user?->country_id ?? CurrentCountry::get()?->getKey();

        return [
            Field::select(IdentityDocumentService::COUNTRY_FIELD)
                ->label(__('auth::identity.country'))
                ->options(Country::allOptions())
                ->searchable()
                ->default($country === null ? null : (string) $country)
                ->required(),
            Field::select(IdentityDocumentService::TYPE_FIELD)
                ->label(__('auth::identity.document_type'))
                ->options(IdentityDocumentType::options())
                ->default($user?->identity_document_type?->value)
                ->required(),
            Field::upload(IdentityDocumentService::FIELD)
                ->label(__('auth::identity.documents'))
                ->help(__('auth::identity.documents_help'))
                ->accept(IdentityDocumentService::acceptedMimeTypes())
                ->maxSize(IdentityDocumentService::MAX_KB)
                ->maxFiles(IdentityDocumentService::MAX_FILES)
                ->addLabel(__('auth::identity.add'))
                ->required()
                // Les photos déjà envoyées, pour en ajouter (décision 2026-11-25-identite-plusieurs-photos).
                ->files($this->user instanceof User ? app(IdentityDocumentService::class)->current($this->user) : []),
            // L'accord du membre pour la vérification : à quoi elle sert, qui voit la pièce, combien de temps elle est
            // gardée (décision 2026-11-29-consentements). Coché d'office s'il l'a déjà donné.
            Field::checkbox(IdentityDocumentService::CONSENT_FIELD)
                ->label(__('auth::identity.consent', ['app' => config('app.name')]))
                ->help(__('auth::identity.consent_help', ['days' => (int) config('auth.account_deletion.grace_days'), 'app' => config('app.name')]))
                ->default($user?->identity_consented_at !== null)
                ->required()
                ->rules(['accepted']),
        ];
    }

    /**
     * Le titre de la page : le libellé du lien (décision 2026-11-28-profil-pages).
     */
    public function navigationTitle(): string
    {
        return __('auth::mobile.profile.identity');
    }

    /**
     * Où en est le compte, en sous-titre, aligné à gauche comme tout le formulaire, sans titre de contenu (décision
     * 2026-11-29-identification-sous-titre) : identifié depuis le…, ou à envoyer. En cours de vérification, rien : la note
     * le dit (décision 2026-11-29-identification-en-cours-en-note).
     */
    public function subtitle(): ?string
    {
        $user = $this->user instanceof User ? $this->user : null;
        if ($user?->identified_at !== null) {
            return __('auth::identity.subtitle.identified', ['date' => $user->identified_at->copy()->locale(app()->getLocale())->isoFormat('LL')]);
        }
        if ($this->isPending($user)) {
            return null;
        }

        return __('auth::identity.subtitle.missing');
    }

    /**
     * En cours de vérification par l'équipe : la note le dit, à la place du sous-titre (décision
     * 2026-11-29-identification-en-cours-en-note).
     */
    public function notice(): ?string
    {
        $user = $this->user instanceof User ? $this->user : null;

        return $this->isPending($user) ? __('auth::identity.notice.pending') : null;
    }

    /**
     * Une pièce envoyée, pas encore validée.
     */
    private function isPending(?User $user): bool
    {
        return $user !== null && app(IdentityDocumentService::class)->isPending($user);
    }

    public function submission(): Submission
    {
        return Submission::toRoute('api.v1.auth.me.identity.update', SuccessAction::BACK, __('auth::identity.sent'));
    }

    public function submitLabel(): string
    {
        return __('auth::identity.submit');
    }
}
