<?php

use App\Http\Middleware\SetSessionLocale;
use App\Models\Setting;
use App\Support\AppLink;
use App\Support\LegalDocuments;
use Bza\Form\Support\Locales;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Page d'accueil : logo et description de l'application. Connexion et
// inscription n'existent que dans l'app mobile (décision
// 2026-11-19-contrat-accueil-description-regions).
Route::middleware(SetSessionLocale::class)->group(function (): void {
    Route::get('/', function () {
        return view('home', [
            'name' => (string) config('app.name'),
            'description' => Setting::current()->localizedDescription(),
            'locales' => Locales::options(),
        ]);
    })->name('home');

    // Choix de la langue par le visiteur, gardé en session (décision
    // 2026-11-20-contrat-accueil-nom-langue).
    // Formulaire de la liste déroulante : `GET /locale?locale=en`, sans JavaScript.
    Route::get('/locale', function (Request $request) {
        $locale = $request->query('locale');
        abort_unless(is_string($locale) && in_array($locale, Locales::values(), true), 404);

        $request->session()->put(SetSessionLocale::SESSION_KEY, $locale);

        return redirect()->route('home');
    })->name('locale.switch');
});

// Les textes juridiques, publics, ouverts depuis l'app (décision 2026-11-29-consentements) : `/legal/terms?lang=fr`.
Route::get('/legal/{document}', function (Request $request, string $document) {
    $locale = $request->query('lang');
    $locale = is_string($locale) && in_array($locale, Locales::values(), true) ? $locale : app()->getLocale();
    $html = LegalDocuments::html($document, $locale);
    abort_if($html === null, 404);

    return view('legal', ['html' => $html, 'locale' => $locale, 'title' => __('legal.'.$document, [], $locale)]);
})->whereIn('document', LegalDocuments::DOCUMENTS)->name('legal.show');

// Un lien d'e-mail qui ouvre l'app sur une de ses pages : `/open/conversations/<uuid>` → `stay://conversations/<uuid>`
// (décision 2026-12-09-avis-lien-direct-email).
Route::get('/open/{path}', fn (string $path) => redirect()->away(AppLink::target($path)))
    ->where('path', '[A-Za-z0-9/._-]+')
    ->name('app.open');
