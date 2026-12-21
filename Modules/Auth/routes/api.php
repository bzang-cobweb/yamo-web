<?php

use Illuminate\Support\Facades\Route;
use Modules\Auth\Http\Controllers\Api\AccountController;
use Modules\Auth\Http\Controllers\Api\EmailChangeController;
use Modules\Auth\Http\Controllers\Api\EmailVerificationController;
use Modules\Auth\Http\Controllers\Api\EmergencyContactController;
use Modules\Auth\Http\Controllers\Api\IdentityController;
use Modules\Auth\Http\Controllers\Api\LoginController;
use Modules\Auth\Http\Controllers\Api\LogoutController;
use Modules\Auth\Http\Controllers\Api\MemberBlockController;
use Modules\Auth\Http\Controllers\Api\MemberMeasureController;
use Modules\Auth\Http\Controllers\Api\MemberReportController;
use Modules\Auth\Http\Controllers\Api\NotificationSettingsController;
use Modules\Auth\Http\Controllers\Api\PasswordController;
use Modules\Auth\Http\Controllers\Api\PasswordResetController;
use Modules\Auth\Http\Controllers\Api\PersonalDataController;
use Modules\Auth\Http\Controllers\Api\PersonalInfoController;
use Modules\Auth\Http\Controllers\Api\PhoneChangeController;
use Modules\Auth\Http\Controllers\Api\PhoneVerificationController;
use Modules\Auth\Http\Controllers\Api\PreferencesController;
use Modules\Auth\Http\Controllers\Api\PreferredNameController;
use Modules\Auth\Http\Controllers\Api\ProfileController;
use Modules\Auth\Http\Controllers\Api\ProfileMenuController;
use Modules\Auth\Http\Controllers\Api\ProfileVisibilityController;
use Modules\Auth\Http\Controllers\Api\RegisterController;
use Modules\Auth\Http\Controllers\Api\ResidenceController;
use Modules\Auth\Http\Controllers\Api\SessionController;
use Modules\Auth\Http\Controllers\Api\UserAddressController;
use Modules\Auth\Http\Controllers\Api\UserPhoneController;
use Modules\Auth\Http\Controllers\Api\VerificationController;
use Modules\Auth\Models\User;
use Modules\Auth\Models\UserAddress;

// Routes d'API du module Auth (préfixe `api`, noms `api.`) : chaque route qui agit
// sur un modèle porte la garde `can:` de sa policy (bza-laravel:create-policy).

Route::prefix('v1/auth')->name('v1.auth.')->group(function () {
    // Se connecter avec le mot de passe ; « Bon retour » par code ; s'inscrire par code (décision
    // 2026-11-30-connexion-et-inscription-separees).
    Route::post('login', [LoginController::class, 'login'])
        ->middleware('throttle:auth-login')
        ->name('login');
    Route::post('login/code', [LoginController::class, 'code'])
        ->middleware('throttle:auth-login')
        ->name('login.code');
    Route::post('register/code', [RegisterController::class, 'code'])
        ->middleware('throttle:auth-login')
        ->name('register.code');
    // L'étape du mot de passe, après le code (décision 2026-11-28-connexion-panneau).
    Route::post('session', [SessionController::class, 'store'])
        ->middleware('throttle:auth-login')
        ->name('session');
    Route::post('register', [RegisterController::class, 'register'])
        ->middleware('throttle:auth-register')
        ->name('register');
    Route::post('password/code', [PasswordResetController::class, 'code'])
        ->middleware('throttle:auth-login')
        ->name('password.code');
    Route::post('account/restore', [AccountController::class, 'restore'])
        ->middleware('throttle:auth-codes')
        ->name('account.restore');
    Route::post('password/reset', [PasswordResetController::class, 'reset'])
        ->middleware('throttle:auth-codes')
        ->name('password.reset');
    Route::post('codes/verify', [VerificationController::class, 'verify'])
        ->middleware('throttle:auth-codes')
        ->name('codes.verify');
    Route::post('codes/resend', [VerificationController::class, 'resend'])
        ->middleware('throttle:auth-codes')
        ->name('codes.resend');

    // L'aperçu d'une photo d'identité, par un lien signé de quelques minutes (décision 2026-11-25-identite-plusieurs-photos).
    Route::get('identity-documents/{uuid}', [IdentityController::class, 'show'])
        ->middleware('signed:relative')
        ->name('identity-documents.show');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [LogoutController::class, 'logout'])->name('logout');
        Route::get('me', [ProfileController::class, 'show'])->can('me', User::class)->name('me');
        Route::get('me/menu', [ProfileMenuController::class, 'index'])->can('me', User::class)->name('me.menu');
        Route::get('me/attention', [ProfileMenuController::class, 'attention'])->can('me', User::class)->name('me.attention');
        Route::get('me/menu/{menu}', [ProfileMenuController::class, 'show'])->can('me', User::class)->name('me.menu.show');
        Route::delete('me', [AccountController::class, 'destroy'])->can('deleteMe', User::class)->middleware('throttle:auth-codes')->name('me.destroy');
        Route::patch('me/personal-info', [PersonalInfoController::class, 'update'])->can('updateMe', User::class)->name('me.personal-info.update');
        Route::patch('me/preferred-name', [PreferredNameController::class, 'update'])->can('updateMe', User::class)->name('me.preferred-name.update');
        Route::put('me/password', [PasswordController::class, 'update'])->can('updateMe', User::class)->name('me.password.update');
        Route::post('me/identity', [IdentityController::class, 'update'])->can('updateMe', User::class)->name('me.identity.update');
        Route::patch('me/preferences', [PreferencesController::class, 'update'])->can('updateMe', User::class)->name('me.preferences.update');
        Route::patch('me/notifications', [NotificationSettingsController::class, 'update'])->can('updateMe', User::class)->name('me.notifications.update');
        Route::put('me/residence', [ResidenceController::class, 'update'])->can('updateMe', User::class)->name('me.residence.update');
        Route::put('me/emergency-contact', [EmergencyContactController::class, 'update'])->can('updateMe', User::class)->name('me.emergency-contact.update');
        Route::post('me/avatar', [ProfileController::class, 'updateAvatar'])->can('updateMe', User::class)->name('me.avatar.update');
        Route::delete('me/avatar', [ProfileController::class, 'destroyAvatar'])->can('updateMe', User::class)->name('me.avatar.destroy');
        Route::post('me/email', [EmailChangeController::class, 'store'])->can('updateMe', User::class)->middleware('throttle:auth-codes')->name('me.email.store');
        Route::post('me/phone', [PhoneChangeController::class, 'store'])->can('updateMe', User::class)->middleware('throttle:auth-codes')->name('me.phone.store');
        // Numéros supplémentaires (décision 2026-11-27-plusieurs-numeros) ; celui d'un autre compte répond 404 (`UserPhonePolicy`).
        Route::post('me/phones', [UserPhoneController::class, 'store'])->can('updateMe', User::class)->middleware('throttle:auth-codes')->name('me.phones.store');
        Route::post('me/phones/{userPhone}/primary', [UserPhoneController::class, 'primary'])->can('update', 'userPhone')->name('me.phones.primary');
        Route::delete('me/phones/{userPhone}', [UserPhoneController::class, 'destroy'])->can('delete', 'userPhone')->name('me.phones.destroy');
        // Depuis la carte d'un numéro : un code au numéro, puis vérifié ou retiré (décision 2026-11-28-numeros-depuis-les-cartes).
        Route::post('me/phones/{userPhone}/verify', [UserPhoneController::class, 'verify'])->can('update', 'userPhone')->middleware('throttle:auth-codes')->name('me.phones.verify');
        Route::post('me/phones/{userPhone}/deletion', [UserPhoneController::class, 'deletion'])->can('delete', 'userPhone')->middleware('throttle:auth-codes')->name('me.phones.deletion');
        // Vérifier l'e-mail ou le numéro actuel (décision 2026-11-27-verifier-email-telephone).
        Route::post('me/email/verify', [EmailVerificationController::class, 'store'])->can('updateMe', User::class)->middleware('throttle:auth-codes')->name('me.email.verify');
        Route::post('me/phone/verify', [PhoneVerificationController::class, 'store'])->can('updateMe', User::class)->middleware('throttle:auth-codes')->name('me.phone.verify');
        // Confidentialité (décision 2026-11-27-confidentialite).
        Route::patch('me/privacy/visibility', [ProfileVisibilityController::class, 'update'])->can('updateMe', User::class)->name('me.privacy.visibility.update');
        Route::post('me/personal-data', [PersonalDataController::class, 'store'])->can('updateMe', User::class)->middleware('throttle:3,60')->name('me.personal-data.store');

        // Adresses du compte (décisions 2026-11-18-adresse-du-compte-modele et
        // 2026-11-18-useraddress-dans-auth). Celle d'un autre compte répond 404
        // (`UserAddressPolicy`).
        Route::post('me/addresses', [UserAddressController::class, 'store'])->can('create', UserAddress::class)->name('me.addresses.store');
        Route::patch('me/addresses/{userAddress}', [UserAddressController::class, 'update'])->can('update', 'userAddress')->name('me.addresses.update');
        Route::delete('me/addresses/{userAddress}', [UserAddressController::class, 'destroy'])->can('delete', 'userAddress')->name('me.addresses.destroy');
    });
});

// « Signaler » un membre, depuis sa page ou son panneau (décision 2026-12-20-signaler-un-membre).
Route::middleware(['auth:sanctum', 'throttle:10,1'])->post('v1/members/{member}/report', [MemberReportController::class, 'store'])->whereNumber('member')->name('v1.members.report');
// Écrire à l'équipe dans le fil de son signalement (contrat 2026-12-20-suivi-des-signalements).
Route::middleware(['auth:sanctum', 'throttle:10,1'])->post('v1/member-reports/{report}/messages', [MemberReportController::class, 'message'])->whereNumber('report')->name('v1.member-reports.messages.store');
// Écrire à l'équipe dans le fil d'une mesure (contrat 2026-12-21-mesures-d-un-signalement).
Route::middleware(['auth:sanctum', 'throttle:10,1'])->post('v1/member-measures/{measure}/messages', [MemberMeasureController::class, 'message'])->whereNumber('measure')->can('message', 'measure')->name('v1.member-measures.messages.store');
// Bloquer et débloquer un membre, depuis sa page ou « Membres bloqués » (contrat 2026-12-20-bloquer-un-membre).
Route::middleware(['auth:sanctum', 'throttle:30,1'])->group(function (): void {
    Route::post('v1/members/{member}/block', [MemberBlockController::class, 'store'])->whereNumber('member')->can('block', 'member')->name('v1.members.block');
    Route::delete('v1/members/{member}/block', [MemberBlockController::class, 'destroy'])->whereNumber('member')->can('block', 'member')->name('v1.members.unblock');
});
