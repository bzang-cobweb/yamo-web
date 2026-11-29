<?php

namespace Modules\Auth\Support;

use App\Support\LegalDocuments;
use Bza\Form\Support\FormAction;

/**
 * Les liens vers les conditions d'utilisation et la politique de confidentialité, sous un formulaire (l'inscription,
 * « Conditions et confidentialité » ; décision 2026-11-29-consentements) : l'app ouvre leurs pages dans son navigateur,
 * dans la langue de la requête.
 */
final class LegalLinks
{
    /** @return list<FormAction> */
    public static function actions(): array
    {
        $locale = app()->getLocale();

        return [
            FormAction::link(__('legal.terms'))->key('terms')->url(LegalDocuments::url(LegalDocuments::TERMS, $locale)),
            FormAction::link(__('legal.privacy'))->key('privacy')->url(LegalDocuments::url(LegalDocuments::PRIVACY, $locale)),
        ];
    }
}
