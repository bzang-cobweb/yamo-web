<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Balayage de la table des routes : toute route de contrôleur de l'application
 * ou d'un module porte une garde `can:` (policy ou capacité Gate), sauf celles
 * listées ici avec leur motif (bza-laravel:create-policy).
 */
class RouteGuardTest extends TestCase
{
    /** @var array<string, string> URI => motif */
    private const WITHOUT_CAN = [
        'api/v1/auth/login' => 'publique : connexion, limitée par throttle:auth-login',
        'api/v1/auth/register' => 'publique : inscription, limitée par throttle:auth-register ; exige un défi d\'inscription au code validé et au mot de passe choisi',
        'api/v1/auth/session' => 'publique : étape du mot de passe, limitée par throttle:auth-login ; exige un défi au code validé depuis moins de 30 minutes',
        'api/v1/auth/password/code' => 'publique : mot de passe oublié, limitée par throttle:auth-login ; ne révèle pas si un compte existe',
        'api/v1/auth/account/restore' => 'publique : récupérer son compte en attente de suppression, limitée par throttle:auth-codes ; exige un défi de connexion dont le code a été validé',
        'api/v1/auth/password/reset' => 'publique : nouveau mot de passe, limitée par throttle:auth-codes ; exige un défi dont le code a été validé',
        'api/v1/auth/login/code' => "publique : « Bon retour », un code vers l'identifiant mémorisé, limitée par throttle:auth-login ; le code validé ouvre la session (décision 2026-11-30-connexion-et-inscription-separees)",
        'api/v1/auth/register/code' => "publique : le départ de l'inscription, un code vers l'identifiant, limitée par throttle:auth-login ; même réponse que le compte existe ou non (décision 2026-11-30-connexion-et-inscription-separees)",
        'api/v1/auth/codes/verify' => 'publique : validation de code, limitée par throttle:auth-codes ; un défi de changement exige son compte (service)',
        'api/v1/auth/codes/resend' => 'publique : renvoi de code, limité par throttle:auth-codes ; un défi de changement exige son compte (service)',
        'bookings/{booking}/calendar.ics' => "le calendrier d'une réservation acceptée par son lien signé de 30 jours (signed:relative), servi au seul client et au seul propriétaire sur la page de la réservation (décision 2026-12-10-calendrier-et-recu)",
        'bookings/{booking}/receipt' => "le reçu d'une réservation acceptée par son lien signé de 30 jours (signed:relative), servi au seul client et au seul propriétaire sur la page de la réservation (décision 2026-12-10-calendrier-et-recu)",
        'offers/{offer}/calendar.ics' => "le calendrier d'une offre (jours réservés et bloqués, sans donnée du client) par son lien signé sans échéance (signed:relative), servi au seul propriétaire sur la page de l'offre (décision 2026-12-11-exporter-le-calendrier)",
        'api/v1/auth/identity-documents/{uuid}' => "une photo d'identité par son lien signé de quelques minutes (signed:relative), servi au seul compte dans son formulaire (décision 2026-11-25-identite-plusieurs-photos)",
        'api/v1/auth/logout' => 'agit sur le jeton de la requête, pas sur un modèle : gardée par auth:sanctum',
        'api/v1/app' => "publique : nom et description de l'application (page d'accueil)",
        'api/v1/locales' => 'publique : langues disponibles, aucune donnée de compte',
        'api/v1/messages' => "publique : textes de l'interface de l'app, aucune donnée de compte",
        'api/v1/offers/{offer}' => "publique : fiche d'une offre ; policy `show` appelée dans le contrôleur avec le compte facultatif (Sanctum)",
        'api/v1/offers/{offer}/messages' => "écrire à l'éditeur ou lui répondre (décision 2026-11-26-messages-editeur) : la policy `message` dépend du membre envoyé dans la requête ; `OfferMessageRequest::authorize()` l'appelle (404 offre invisible, 403 sinon)",
        'api/v1/countries' => "publique : pays actifs proposés à l'entrée de l'app, aucune donnée de compte",
        // Les routes `v1/notifications` sont retirées (contrat 2026-12-09-sans-notifications).
        'api/v1/conversations/unread-count' => 'le nombre de ses messages non lus : gardée par auth:sanctum',
        'api/v1/my-offers/calendar' => 'le calendrier de ses seules offres (`user_id` du compte) : gardée par auth:sanctum',
        'api/v1/my-offers/calendar/{date}' => 'les demandes de ses seules offres ce jour-là (`user_id` du compte) : gardée par auth:sanctum',
    ];

    public function test_every_controller_route_is_guarded(): void
    {
        $unguarded = [];

        foreach (Route::getRoutes()->getRoutes() as $route) {
            $action = $route->getActionName();

            if (! str_starts_with($action, 'App\\Http\\Controllers\\') && ! preg_match('/^Modules\\\\\w+\\\\Http\\\\Controllers\\\\/', $action)) {
                continue;
            }

            $guarded = collect($route->gatherMiddleware())
                ->contains(fn ($middleware) => is_string($middleware) && str_starts_with($middleware, 'can:'));

            if (! $guarded && ! array_key_exists($route->uri(), self::WITHOUT_CAN)) {
                $unguarded[] = $route->uri();
            }
        }

        $this->assertSame([], $unguarded, 'Routes sans garde can: : '.implode(', ', $unguarded));
    }

    public function test_the_exception_list_only_names_existing_routes(): void
    {
        $uris = collect(Route::getRoutes()->getRoutes())->map->uri()->all();

        foreach (array_keys(self::WITHOUT_CAN) as $uri) {
            $this->assertContains($uri, $uris, "Exception obsolète : {$uri}");
        }
    }
}
