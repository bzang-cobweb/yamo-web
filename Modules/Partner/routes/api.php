<?php

// Routes d'API du module Partner (préfixe `api`, noms `api.`) : les partenaires de l'accueil, sans compte
// (décision 2026-11-23-module-partenaires).

use Illuminate\Support\Facades\Route;
use Modules\Partner\Forms\PartnerForm;
use Modules\Partner\Http\Controllers\Api\MyPartnerController;
use Modules\Partner\Http\Controllers\Api\PartnerController;
use Modules\Partner\Http\Controllers\Api\PartnerInvitationController;
use Modules\Partner\Http\Controllers\Api\PartnerMemberController;
use Modules\Partner\Http\Controllers\Api\PartnerMessageController;
use Modules\Partner\Models\Partner;

// Publiques, visiteur compris : la policy `PartnerPolicy` décide (décision 2026-11-24-partenaires-policy-routes) ; la page
// et le clic l'appellent dans le contrôleur, avec le compte Sanctum s'il y en a un.
Route::middleware('throttle:60,1')->get('v1/partners', [PartnerController::class, 'index'])->can('viewAny', Partner::class)->name('v1.partners.index');
// La fiche d'un partenaire ; la page « Partenaires » est la liste `partner.all` (décision 2026-11-23-partenaires-liste-detail).
Route::middleware('throttle:60,1')->get('v1/partners/{partner}', [PartnerController::class, 'show'])->whereNumber('partner')->name('v1.partners.show');
// Les logos et cartes apparus à l'écran, signalés par lots (décision 2026-12-20-vues-reelles).
Route::middleware('throttle:120,1')->post('v1/partners/views', [PartnerController::class, 'views'])->name('v1.partners.views');
Route::middleware('throttle:30,1')->post('v1/partners/{partner}/click', [PartnerController::class, 'click'])->whereNumber('partner')->name('v1.partners.click');

// « Mes partenaires » : un membre propose, modifie et retire ses partenaires (décision
// 2026-11-24-partenaires-par-les-membres).
Route::middleware('auth:sanctum')->prefix('v1/partners')->name('v1.partners.')->group(function () {
    Route::post('/', [MyPartnerController::class, 'store'])->can('create', Partner::class)->middleware('throttle:10,1')->name('store');
    // `{section}` : une seule étape, depuis la page du partenaire (décision 2026-12-05-page-partenaire).
    Route::patch('{partner}/{section?}', [MyPartnerController::class, 'update'])->whereNumber('partner')->whereIn('section', array_keys(PartnerForm::STEP_FIELDS))->can('update', 'partner')->name('update');
    Route::delete('{partner}', [MyPartnerController::class, 'destroy'])->whereNumber('partner')->can('delete', 'partner')->name('destroy');
    // Prolonger son affichage : un abonnement (décision 2026-12-03-abonnements).
    Route::post('{partner}/extend', [MyPartnerController::class, 'extend'])->whereNumber('partner')->can('extend', 'partner')->middleware('throttle:10,1')->name('extend');
    // « En vedette » : sa formule de mise en avant (contrat 2026-12-20-partenaire-en-vedette).
    Route::post('{partner}/promote', [MyPartnerController::class, 'promote'])->whereNumber('partner')->can('promote', 'partner')->middleware('throttle:10,1')->name('promote');
    // Écrire aux autres membres, dans son fil (décision 2026-11-27-partenaire-messages).
    // Faire ou défaire un administrateur, par un administrateur (décision 2026-11-27-membre-administrateur).
    Route::patch('{partner}/members/{user}', [PartnerMemberController::class, 'update'])->whereNumber(['partner', 'user'])->can('manageMembers', 'partner')->middleware('throttle:30,1')->name('members.update');
    // Le quitter, pour tout compte rattaché, sauf le dernier administrateur (décision 2026-12-17-quitter-le-partenaire).
    Route::delete('{partner}/membership', [PartnerMemberController::class, 'leave'])->whereNumber('partner')->can('space', 'partner')->middleware('throttle:10,1')->name('leave');
    // Retirer un autre compte, par un administrateur (décision 2026-11-27-membre-retirer).
    Route::delete('{partner}/members/{user}', [PartnerMemberController::class, 'destroy'])->whereNumber(['partner', 'user'])->can('manageMembers', 'partner')->middleware('throttle:30,1')->name('members.destroy');
    // Inviter un membre et annuler une invitation, par un administrateur (décision 2026-12-05-invitations-partenaire).
    Route::post('{partner}/invitations', [PartnerInvitationController::class, 'store'])->whereNumber('partner')->can('manageMembers', 'partner')->middleware('throttle:20,1')->name('invitations.store');
    Route::delete('{partner}/invitations/{invitation}', [PartnerInvitationController::class, 'destroy'])->whereNumber(['partner', 'invitation'])->can('manageMembers', 'partner')->middleware('throttle:30,1')->name('invitations.destroy');
    Route::post('{partner}/messages', [PartnerMessageController::class, 'store'])->whereNumber('partner')->can('message', 'partner')->middleware('throttle:20,1')->name('messages.store');
});

// Répondre à une invitation, par l'invité (décision 2026-12-05-invitations-partenaire).
Route::middleware(['auth:sanctum', 'throttle:20,1'])->post('v1/partner-invitations/{invitation}/answer', [PartnerInvitationController::class, 'answer'])->whereNumber('invitation')->name('v1.partner-invitations.answer');
