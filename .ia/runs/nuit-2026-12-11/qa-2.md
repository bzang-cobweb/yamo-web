RAPPORT QA — chantier 2026-12-11-mes-offres-ameliorations, vérification finale (points 4, 5, 10, 6, 7, 3)
Go : oui

Base du verdict : rejoué moi-même.
- `ddev artisan test --compact` : 1256 passed (9626 assertions), 115 s.
- Pint --test sur les 40 fichiers PHP modifiés d31899cc^..5c4660f3 : passed.
- Migrations (état local : les trois sont « Ran ») ; `migrate:rollback --pretend --step=3` : drop offer_daily_stats, drop bookings.discount, drop offer_prices. Toutes additives (table neuve, colonne nullable), down symétriques.
- MariaDB local, en transaction annulée (rollback vérifié, 0 ligne restante) :
  - upsert `offer_daily_stats` : [k,k] puis [k] puis clicks -> views=3, clicks=1 sur une seule ligne (offer_id, date) ; last(7)=3, last(1)=3 ; bookingsSince, occupancy ([0,31]) et revenue (null) s'exécutent sans erreur (whereDate, sum).
  - StayPricing::quote avec prix 100, période 3-5 janv. à 200, réductions 10 % / 20 % : 1->3 janv. = 200 ; 1->4 = 400 ; 5->6 = 200 (dernier jour inclus) ; 6->8 = 200 (jour suivant la période au prix de base) ; 7 jours = 1000 - 10 % = 900 ; 28 jours = 3100 - 20 % = 2480 ; 27 jours = 3000 - 10 % = 2700. Bornes exactes, pas de décalage d'un jour.
- Textes fr/en/de : comparaison des clés de booking, rental, offer : aucune clé manquante dans aucune des trois langues.
- Relecture du code : OfferPriceController (route `->can('update','offer')`, destroy refuse un prix d'une autre offre : 404), OfferPriceListing (filtre sur l'offre du propriétaire, `whereRaw 1=0` sinon), OfferPriceForm::forRecord (404 hors propriétaire), chevauchement `<=`/`>=` inclusif, BookingService (total et discount figés à l'envoi, recalcul à l'édition au `unit_price` figé, `discount` null sans réduction donc réservations existantes inchangées), Booking::isTooLateToCancel / BookingPolicy / note de « Réserver » sur `cancelNoticeHours()` (24/120/336 h, vide = Setting), min_days/notice_days validés côté serveur (notBefore, atLeastDays) avec « jour »/« jours » à la fiche, grille décalée par `dateRange`, reçu avec la ligne `discount`.

Ne couvre pas : rendu dans l'app mobile ni parcours navigateur (pas de grille preuve-navigateur rejouée : tout est servi par l'API, vérifié par tests et JSON) ; le worker de file et les notifications (queue:restart) ; les données de production ; un test HTTP réel d'un tiers qui supprime le prix d'une autre offre (je l'ai établi par lecture du code et des routes, pas par un test rejoué) ; le fuseau horaire exécuté avec un pays hors du fuseau serveur.

Bloquants : 0

Majeurs : 0

Mineurs : 3
- Fuseau horaire : `OfferPriceListing::query()` (`ends_on >= today()`), le compteur « périodes à venir » de OfferSpaceMenu et surtout les statistiques (`OfferStatistics::record/last`, mois d'occupation et de revenus via `today()` dans OfferSpaceMenu::statistics) utilisent `today()` du serveur, alors que le formulaire de réservation, lui, prend le jour du pays de l'offre (`country->today()`, décision 2026-11-25-fuseau-par-pays). Écart de quelques heures par nuit au plus ; sans conséquence sur les montants. À aligner si le pays n'est pas dans le fuseau serveur.
- Non-régression à l'édition : à la modification d'une réservation, le total est recalculé avec les périodes ET réductions actuelles de l'offre (seul le prix de base est figé). Une période ou réduction ajoutée après l'envoi change donc le total d'une demande modifiée. Conforme à la décision lue (« prix figé » = prix de base), mais à savoir.
- Tests : aucun test ne couvre le DELETE d'un prix par un non-propriétaire, ni la suppression d'un prix d'une autre offre via sa propre offre (protégés par `can('update')` et le contrôle `offer_id`, vérifiés par lecture seulement). Docblock orphelin « Un départ au plus MAX_DAYS jours… » collé au-dessus de la docblock de discountHelp dans OfferBookingForm, et deux docblocks empilés dans Offer.php (prices()/blockedDates() et CANCELLATION_POLICIES/detail()) : cosmétique.
