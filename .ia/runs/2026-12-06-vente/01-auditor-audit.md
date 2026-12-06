RAPPORT — 2026-12-06-vente · tâche 01 (audit avant implémentation)
STATUT : TERMINÉ — non commité (voir Reste ouvert)

Livrable      : .ia/memory/spec_vente.json — spec du code existant, 9 concepts (offre/domaine, formulaire, affichage,
                demandes, calendrier, recherche, notifications, démo/reset, tests), avec fichiers:lignes, points
                d'intervention, 3 contradictions et 9 risques.
Preuve        : lecture seule. JSON validé (`python3 -m json.tool .ia/memory/spec_vente.json`). Chaque affirmation cite
                un fichier:ligne qu'on peut relire. Aucun test lancé, aucune migration.
Périmètre     : .ia/memory/spec_vente.json, .ia/runs/2026-12-06-vente/01-auditor-audit.md (créés). Rien d'autre.
Déplacements  : aucun. L'arbre avait déjà des modifications non commitées d'une autre session (OfferListing l.333-353,
                OfferNotificationFilter, BookingApiTest, NotificationFiltersTest, modules Notification/Partner/
                Subscription) : je les ai lues telles quelles, sans y toucher.
Non couvert   : back-office Filament (seulement survolé), FieldComponent (visibleWhen côté back-office),
                RemindBookingsCommand / BookingReminder / Answer-Refuse-Cancel-Message-InviteReview forms /
                BookingPolicy (relevés par grep, non lus en entier), module Subscription, décisions de
                .ia/context/decisions (citées d'après les commentaires du code), types SQL exacts de `offers`.
                Le skill d'enveloppe `audit-source` est introuvable sur la machine : j'ai suivi la forme des specs
                voisines.
Effets de bord: aucun.
Règle générale: « ce qu'une offre peut recevoir comme demande » a un seul point d'entrée,
                `Domain::bookingType()` (RentalDomain l.538-541). Six appelants le lisent : OfferBookingForm l.56,
                BookingService l.44, OfferDetailResource l.273, OfferPolicy l.114, et indirectement BookingEditForm
                (par héritage) et ReceivedBookingListing l.81-83 (commentaire « un type par logement »). Ces endroits
                ne se contredisent pas : il faut changer le point d'entrée (une liste de types), pas les endroits un par un.
                Le prix (libellé, unité) vit dans Domain/RentalDomain, mais `priceLabel()` ne connaît pas l'offre.
Reste ouvert  :
  - Commit : pas fait. Une consigne de l'utilisateur, gardée en mémoire, dit « demander l'accord avant chaque commit ».
    Elle passe avant la règle de commit de l'agent. Commit proposé (à faire après accord) :
      git add -- .ia/memory/spec_vente.json .ia/runs/2026-12-06-vente/01-auditor-audit.md
      git commit -m "Audit vente : état des offres, demandes, calendrier et filtres avant implémentation" -- .ia/memory/spec_vente.json .ia/runs/2026-12-06-vente/01-auditor-audit.md
  - C1/C2/C3 ci-dessous à trancher avant les tâches 4, 5 et 9 du découpage.

## Par concept — fichiers:lignes clés et points d'intervention

1. Offre et domaine
   - Offer.php l.76 (fillable), l.170-187 (casts, details array), l.700-721 (detail/detailIn). Ni transaction, ni scope sur details.
   - RentalDomain l.22 PROPERTY_TYPES (sans land) ; l.196-279 attributes (rental_type et bedrooms *required*) ;
     l.375-390 formSteps ; l.103-122 priceUnit/priceUnitWhen ; l.538-541 bookingType ; l.396-524 filters/applyFilters.
   - Domain l.22 COMMON_FIELDS ; l.63 priceLabel() sans offre ; l.195 formattedPrice final ; l.211 bookingType.
   - category_id n'a aucun lien avec property_type (OfferForm l.161, OfferCategory::options l.174).
   - Validation : les Field du domaine via OfferForm/OfferRequest ; `exclude_unless` pour visibleWhen (Field l.947-962).
     OfferService::columns l.247-252 réécrit à null un attribut exclu.
   → Ajouter transaction (+ migration qui remplit les offres existantes), land, negotiable, land_title ; rendre
     rental_type/bedrooms conditionnels ; ajouter un priceLabel par offre ; priceUnit à null pour une vente ; bookingType → liste.

2. Formulaire de l'offre
   - OfferForm l.156-310 (champs), l.317-329 (prix, suffixe d'un seul champ), l.350-380 (allSteps : champs présents,
     pas visibles) ; Step.php sans condition ; app : DynamicForm l.102-113 montre une étape même vide.
   - Édition par étape : OfferController l.86 + keptInput l.106-120 ; OfferSpaceMenu::information l.177-197.
   → « Vendre : pas d'étape Règles » est impossible à la création sans changer le package et l'app (R3).

3. Affichage
   - OfferCardTitle l.19-41 ← RentalDomain::itemTypeLine l.83-97 / itemTitle l.64-77 (cartes, fiche composed_title,
     OfferHeading l.34, sous-titre d'abonnement, calendrier).
   - OfferDetailResource l.105-108 (prix), l.247-266 + 311-349 (facts), l.271-290 (booking : type, label, link).
   - Cartes : OfferBrowseListing l.322-345, OfferListing l.282-358, WishlistOffersListing l.162.
   → « À vendre » dans itemTypeLine/itemTitle ; « Prix de vente », « · Négociable », titre foncier ; bouton « Demander » /
     « Demander une visite ».

4. Demandes
   - Booking.php : pas de colonne d'heure ; overlapping l.248 = séjours seulement ; dateLines/period par type.
   - OfferBookingForm l.54-57 type() = domaine ; l.86-120 champs par type, **même nom check_in** ;
     onePending l.192-204 (visite, sans filtre de type) ; noOwnOverlap l.139-187 (séjour).
   - BookingService::request l.44 : le type vient du domaine, jamais de la requête ; answer l.163-191 ;
     OfferAvailability::conflicts l.25-43 : deux visites le même jour **sont déjà acceptables**.
   - BookingEditForm : ne redéfinit pas type() (R5).
   - BookingAcceptForm l.46-59 / 88-99 : déjà correct pour plusieurs visites.
   - Avis : InviteReviewsCommand l.19-49, OfferPolicy::review l.93-96 : les visites invitent aujourd'hui (C1).
   - ReceivedBookingListing l.81-83 : filtre Séjour/Visite masqué quand une offre est choisie.
   → Champ type dans le formulaire (meublée en location), BookingService lit le type validé, onePending filtré par type,
     type() redéfini dans BookingEditForm, OfferPolicy::book sur la liste de types, visibleWhen du filtre retiré.

5. Calendrier
   - OfferCalendar l.321-357 (states), l.429-438 (visitsOn/coversNight), l.227-277 (day, « Bloquer » refusé seulement
     par un séjour accepté) ; accès : routes/api.php l.60-61 (can update), OfferSpaceMenu l.95-96 : **toute offre a déjà
     un calendrier**, sans restriction aux meublées.
   → Rien à ouvrir. À trancher : deux visites en attente le même jour = « conflict » (l.345, testé).

6. Recherche et filtres
   - FiltersOffers l.34-83 (la région passe avant les filtres du domaine), l.23 PRICE_SCOPE_FILTERS = region, rental_type ;
     l.155-182 applyOfferFilters. OfferBrowseListing l.140-156 ; OfferListing l.163-188 (SEARCH_FILTERS_KEPT) ;
     FiltersBookings l.39-109 ; OfferNotificationFilter l.303-306, l.340-347 (rental_type).
   → « Louer / Acheter » avant la région (nouvel emplacement), transaction dans PRICE_SCOPE_FILTERS, rental_type et
     available_from visibles seulement pour « Louer ».

7. Notifications
   - BookingNotification l.64-84 et OfferNotificationFilter l.116-143 : dépendent du type de la demande (ça marche avec plusieurs types).
   - BookingThreadDetailsService l.52-76. BookingResource l.87-89 / l.130 : visite ⇒ « Loyer mensuel » + lignes
     au mois (R6) ; l.206 rental_type.
   → Les lignes doivent dépendre de l'offre (vente, meublée), pas seulement du type de demande.

8. Démo et reset
   - DemoSeeder l.86-88 (offres créées seulement si le membre en a moins de 20), l.223-292 (BookingService::request sans type), l.315-335
     BOOKINGS ; ResetBookingsCommand l.49-54 (vide les demandes, relance DemoSeeder).
   → Nouvelles offres idempotentes par titre ; `type` accepté dans les données de BookingService::request.

9. Tests qui figent l'existant — liste complète dans spec.concepts.9 ; les principaux :
   BookingApiTest::test_the_offer_page_serves_the_button_by_type_and_never_to_its_owner,
   ::test_the_form_asks_dates_and_guests_for_a_stay_and_a_date_for_a_visit, ::test_invalid_requests_are_refused,
   ::test_requests_and_my_bookings_filter_stays_and_visits ; OfferApiTest::test_the_app_form_comes_in_the_5_steps_of_the_domain ;
   OfferCalendarApiTest::test_two_pending_visits_on_the_same_day_are_an_overlap ;
   InviteReviewsCommandTest::test_members_of_recently_completed_bookings_are_invited_once ;
   OfferReviewApiTest::test_the_api_refuses_what_the_app_hides.

## Contradictions et risques (détail dans spec.contradictions_et_risques)
- C1 Le contrat dit « seul un séjour invite à un avis, comme aujourd'hui ». C'est faux : une visite terminée invite et donne droit à un avis (le code et 2 tests le figent).
- C2 Le contrat veut « une demande en attente par type ». Aujourd'hui, plusieurs séjours en attente sont permis (décision 2026-11-21, testée) ; et la limite des visites compte tous les types.
- C3 Le contrat parle de « date et heure » pour une visite. Il n'y a aucune colonne d'heure : une visite n'a qu'une date.
- R1 visibleWhen n'accepte qu'une seule condition : impossible de dire « vente et terrain » pour le titre foncier.
- R2 dependsOn donne un seul parent par option : impossible d'exprimer « terrain loué → seulement longue durée ».
- R3 Les étapes n'ont pas de condition, et l'app n'escamote pas une étape vide.
- R4 Séjour et visite utilisent le même champ check_in, avec des libellés, des règles et un calendrier différents.
- R5 BookingEditForm prend le type de l'offre, pas celui de la demande.
- R6 BookingResource suppose « visite = location non meublée ».
- R7 Les offres existantes n'ont pas de clé transaction ; les filtres sur details->… sont à vérifier sur MariaDB.
- R8 priceLabel ne reçoit pas l'offre, formattedPrice est final, et le suffixe du prix ne suit qu'un seul champ.
- R9 Des commentaires de code deviendront faux (« un type par logement »).
