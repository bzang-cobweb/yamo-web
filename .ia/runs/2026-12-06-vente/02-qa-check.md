RAPPORT QA — 2026-12-06-vente (fin de chantier)
Go : oui
Base du verdict : rejoué moi-même.
- `ddev exec php artisan test --compact` : 1182 passed (8884 assertions), 0 échec.
- `npx jest` (mobile) : 85 suites, 651 tests passed ; `npx tsc --noEmit -p .` : aucune erreur.
- Tests jetables écrits hors livrable (ZzQaTmpTest, ZzQaTwoTest, supprimés), SQLite :
  * C4/C5/C6 meublée : visite + séjour du même membre acceptés ; 2e visite en attente du même membre -> 422 visit_date ;
    2 visites du même jour acceptées toutes les deux (2 ACCEPTED) ; 2 séjours chevauchants : le 2e est refusé automatiquement
    après l'acceptation du 1er (403 « a déjà une réponse », statut refused) ; formulaire titre « Demander », options
    stay/visit (« Un séjour » / « Une visite »).
  * C8 calendrier meublée : le jour des 2 visites acceptées = `accepted` ; (pending jamais `conflict` : couvert par OfferCalendarApiTest vert).
  * C3 fiche vente : price = « Prix de vente » / « 45 000 000 FCFA · Négociable », composed_title « À vendre · Appartement »,
    booking.label « Demander une visite ».
  * C7 : PUT /review sur une vente -> 403 ; `booking:invite-reviews` n'invite pas la vente (review_invited_at nul), invite la location témoin.
  * C1/C2 création via POST /api/v1/offers : vente appartement avec valeurs de location résiduelles (rental_type, charges,
    available_from, deposit…) -> toutes ignorées (null), price = sale_price ; chambre vendue OK ; vente sans sale_price -> 422 ;
    terrain vendu : rooms/bedrooms ignorés, surface gardée ; terrain loué `furnished` -> 422 rental_type, `long_term` OK, rooms/bedrooms/bathrooms ignorés ;
    location sans rental_type -> 422 ; offre sans transaction : comportement inchangé.
  * C9 recherche (SQLite) : transaction en tête ; sale -> [vente] ; rent -> [rent + sans clé] ; max prix sale = 90 000 000, rent = 60 000.
- MariaDB 11.8.6 (ddev, base locale, transaction + rollback, aucune donnée modifiée) : requêtes `json_value(details,'$."transaction"') = ?`
  exécutées sans erreur (liste, count, max prix) ; avec région Littoral (34) et période d'affichage posée dans la transaction :
  sale -> ids 38,37,36, max 86 000 000 ; rent -> 22 offres dont l'offre sans clé et le terrain à louer, aucune vente, max 660 000.
  `booking:invite-reviews` (avec `details->transaction` null/!= sale) : exit 0, « 0 review invitation(s) sent », sans erreur SQL.
- C11 : diff relu (Field::alsoVisibleWhen/`visible_when_also`, options `parents`, Step::visibleWhen/`visible_when`, app
  isVisible/isStepVisible/dependentOptions, validateStep avec rang dans allSteps) + tests serveur et app verts.
Ne couvre pas : rendu dans le simulateur / appareil ; flux complet de l'app (saisie réelle du formulaire multi-étapes) ; notifications
  (envoi réel mail/SMS, titres), abonnement d'affichage, Filament ; le chantier voisin des filtres de notifications ; les textes de/en ;
  l'acceptation `séjours` sur MariaDB (tests sur SQLite) ; migrations (aucune lancée).

Bloquants : 0

Majeurs : 0

Mineurs : 3
- Base locale MariaDB : les offres de démo à vendre (ids 36-38) et le terrain à louer (39) ont `starts_at`/`expires_at` nuls (le
  DemoSeeder ne pose pas de période d'affichage) : « Acheter » ne montre donc rien en local tant qu'on n'a pas publié via abonnement
  ou posé une période. Comportement du seeder préexistant pour toutes les offres (les 35 premières ont reçu leur période par la migration
  display_period_at_publication), pas propre à ce chantier ; à savoir avant la recette en simulateur.
- « Titre foncier » n'est pas obligatoire pour un terrain à vendre (POST accepté sans land_title, details.land_title = null). Le contrat
  dit « oui / non » sans « obligatoire » ; à confirmer avec l'humain.
- Critère 5 : le second séjour chevauchant n'est pas « non acceptable » par une erreur explicite mais refusé d'office à l'acceptation du
  premier, puis 403 « a déjà une réponse » ; conforme au résultat attendu, comportement existant.
