<?php

namespace Modules\Auth\Enums;

/**
 * Les permissions vérifiées par le code. Elles se déclarent ici et se synchronisent
 * en base par AuthDatabaseSeeder ; le back-office ne les crée ni ne les supprime.
 */
enum PermissionEnum: string
{
    case ACCESS_ADMIN = 'admin.access';

    case VIEW_USERS = 'users.view';
    case CREATE_USERS = 'users.create';
    case UPDATE_USERS = 'users.update';
    case DELETE_USERS = 'users.delete';

    case VIEW_ROLES = 'roles.view';
    case CREATE_ROLES = 'roles.create';
    case UPDATE_ROLES = 'roles.update';
    case DELETE_ROLES = 'roles.delete';

    case VIEW_PERMISSIONS = 'permissions.view';

    case VIEW_COUNTRIES = 'countries.view';
    case CREATE_COUNTRIES = 'countries.create';
    case UPDATE_COUNTRIES = 'countries.update';
    case DELETE_COUNTRIES = 'countries.delete';

    case VIEW_REGIONS = 'regions.view';
    case CREATE_REGIONS = 'regions.create';
    case UPDATE_REGIONS = 'regions.update';
    case DELETE_REGIONS = 'regions.delete';

    case VIEW_ADDRESSES = 'addresses.view';
    case CREATE_ADDRESSES = 'addresses.create';
    case UPDATE_ADDRESSES = 'addresses.update';
    case DELETE_ADDRESSES = 'addresses.delete';

    case VIEW_OFFERS = 'offers.view';
    case CREATE_OFFERS = 'offers.create';
    case UPDATE_OFFERS = 'offers.update';
    case DELETE_OFFERS = 'offers.delete';

    case VIEW_OFFER_REVIEWS = 'offer_reviews.view';
    case DELETE_OFFER_REVIEWS = 'offer_reviews.delete';

    // Les partenaires de l'accueil (décision 2026-11-23-module-partenaires).
    case VIEW_PARTNERS = 'partners.view';
    case CREATE_PARTNERS = 'partners.create';
    case UPDATE_PARTNERS = 'partners.update';
    case DELETE_PARTNERS = 'partners.delete';

    // Les abonnements : les voir, valider ou refuser un paiement (décision 2026-12-03-abonnements).
    case VIEW_SUBSCRIPTIONS = 'subscriptions.view';
    case UPDATE_SUBSCRIPTIONS = 'subscriptions.update';

    case UPDATE_SETTINGS = 'settings.update';

    // Lire les conversations entre un membre signalé et l'auteur du signalement (contrat
    // 2026-12-20-conversations-signalees).
    case VIEW_REPORTED_CONVERSATIONS = 'conversations.view_reported';

    public function label(): string
    {
        return __('auth::permission.names.'.$this->value);
    }
}
