RAPPORT QA — Supprimer ou archiver une annonce (branche nuit/2026-12-23, 2c13f363..2f584c98)
Go : non

Base du verdict (rejoué par moi le 2026-12-23) :
- Suite complète, SQLite : `ddev exec php artisan test --compact` : 1456 passés, 12751 assertions, 140,72 s.
- Fraîcheur : HEAD 2f584c98. Pendant la vérification, des changements non commités sont apparus (pas de moi) : un test ajouté à `BookingCopyTest.php`, deux mentions « Remplacée par » et la décision `2026-12-23-reservation-garde-sa-copie.md`. Aucun code applicatif modifié. `BookingCopyTest.php` rejoué seul ensuite : 5 passés, 112 assertions.
- Contre-exemples : test temporaire `Modules/Offer/tests/Feature/Api/ZzQaTmpTest.php`, supprimé ensuite (les scénarios sont décrits ci-dessous, à reprendre en tests versionnés).
- MariaDB locale, transaction annulée : 48 réservations, 0 sans annonceur, 0 sans pays, 0 annonceur différent de celui de l'annonce ; recherche sur `offer_title` (casse ignorée), filtre de type, requête d'effacement (0 annonce due) et lecture d'une réservation détachée : sans erreur. Aucun `offer:purge-deleted`, aucun média touché.
- App mobile, lecture de code : `offer_id` seulement déclaré dans un type, `header.link` testé avant usage, `submit.hidden` et `confirm` du menu pris en charge.

Bloquants : 1

B1. La carte « Messages » d'une réservation lit encore l'annonce, pas la copie (contrat §4 : « … messages … lisent cette copie »).
- `Modules/Offer/app/Models/Booking.php:774` (titre), `:782` (photo, normal), `:791` (`offer?->user_id` pour le nom du client).
- Séjour terminé, fil ouvert, `GET /api/v1/lists/conversations` :
  - avant : « Studio du port / Awa / Séjour du 13 déc. … · Terminée » ;
  - annonce renommée : « RENOMMEE / Awa / … » (un séjour terminé ne doit plus bouger) ;
  - annonce effacée : « Séjour du … · Terminée » seulement, `name` vide. Titre perdu pour les deux parties, nom du client perdu pour l'annonceur.
- Aucun test ne lit la carte après renommage ou effacement.

Majeurs : 3

M1. Une acceptation concurrente passe après le retrait : réservation acceptée sur une annonce supprimée.
- `Modules/Offer/app/Services/BookingService.php:199-214` (`answer`) et `:281-289` (`settle`) : le statut n'est pas relu après le verrou.
- Rejoué au niveau du service : réservation chargée « en attente », annonce supprimée (la demande est refusée, client prévenu), puis `answer($stale, true)`. Résultat : `status = accepted`, annonce à la corbeille. En HTTP, cela correspond à une acceptation lancée pendant la suppression (liaison de route et droit évalués avant le verrou) ; la concurrence réelle à deux connexions n'a pas été rejouée.
- Avant le changement, une demande en attente empêchait la suppression.

M2. Les options des filtres Région et Ville de « Mes réservations » viennent encore de l'annonce.
- `Modules/Offer/app/Lists/Concerns/FiltersBookings.php:105` et `:124` (`OfferAddress` des annonces), alors que le filtrage porte sur la copie (`:100-103`).
- Séjour terminé à Douala, puis annonce déplacée à Kribi : « Douala » disparaît des options, « Kribi » apparaît. Le séjour ne se filtre plus par sa ville. Une annonce effacée retire de même sa ville des options.

M3. N+1 introduit par `listing()` sans chargement de l'adresse et du pays.
- `Modules/Offer/app/Support/ReviewsToGive.php:57` : `with` sans `country` ni `address`, sur tous les séjours terminés (non borné).
- `GET /lists/offer.my_reviews?filter[role]=client&filter[view]=pending`, 2 puis 8 séjours : requêtes sur `countries` 8 puis 26, sur `addresses` 6 puis 18 ; total 39 puis 69.

Mineurs : 6

m1. Back-office, liste des réservations : `BookingTable.php:23` charge `country` et `user`, pas `host` ni `address`. +6 réservations : requêtes `addresses` 2 vers 8, `users` 3 vers 9. Par lecture du code, `MemberAdvertiserReviewListing.php:101` ne charge pas `host` non plus (non mesuré).
m2. `docs/annonce-supprimer-archiver.md` : « la conversation … reste lisible » est inexact tant que B1 reste ; la page pose deux questions en tête au lieu d'une.
m3. Lecture du code, non rejoué : la copie garde `address_id`, une ligne partagée. Une modification de cette adresse par l'équipe (`CountryResource/RelationManagers/AddressesRelationManager.php`) change aussi les réservations terminées.
m4. `app/Filament/Resources/SettingResource.php:149` : le commentaire de l'onglet « Réservations » est resté au-dessus du nouvel onglet « Annonces ».
m5. `BookingText.php:82` et `BookingNotification.php:175` construisent `/offers/{offer_id}` sans garde (`/offers/` après effacement). Aucun appelant trouvé : code mort aujourd'hui.
m6. `.ia/runs/nuit-2026-12-23/BILAN.md` dit encore « Reste à faire : tout le contrat ».

Ne couvre pas :
- Concurrence réelle sur MariaDB (deux connexions). En particulier, sous lecture répétable, `OfferService::update()` lit avant de verrouiller dans la transaction du contrôleur : une acceptation simultanée pourrait ne pas être vue (hypothèse, non vérifiée).
- Envoi réel des e-mails et SMS, et leur sort si la transaction est annulée après la mise en file.
- Rendu à l'écran : back-office en navigateur et app mobile sur appareil (pas de preuve navigateur).
- Migration : ni rejouée sur une base vierge MariaDB, ni `down()`. Effacement réel sur MariaDB non exécuté.
- La liste des conversations fait aussi plus de requêtes quand N croît (29 puis 95) : non comparé à la base, donc non attribué à ce livrable.
- Les en-têtes des fils « question » et « abonnement » lient toujours `/offers/{id}` même annonce supprimée (lecture du code ; comportement antérieur, hors « Voir l'annonce »).
- Qualité des traductions allemande et anglaise au-delà de la présence des clés ajoutées.
- Grille documentation (`bza-dev:documentation`) : appliquée seulement à la page nouvelle (question en tête, exactitude), pas à l'ensemble du corpus.

## Second passage (2026-12-23, HEAD 7e57477a)

RAPPORT QA — Supprimer ou archiver une annonce, correctifs 2f584c98..7e57477a
Go : oui (0 bloquant, 0 majeur). Ce verdict remplace le « non » ci-dessus.

Base du verdict (rejoué par moi) :
- `BookingCopyTest` et `OfferRemovalTest` : 19 passés, 210 assertions.
- `BookingApiTest`, `BookingAvailabilityTest`, `BookingThreadTest`, `OfferReviewListingApiTest`, `OfferReviewApiTest`, `BookingWithoutAnswerTest`, `OfferCalendarApiTest`, `OfferApiTest`, `ApplicationTest` : 155 passés, 2014 assertions.
- Contre-exemples rejoués dans un test temporaire, supprimé ensuite.
- Suite complète non relancée (1460 passés selon le demandeur, non vérifié par moi à ce passage).

| Écart | État | Constat rejoué |
|---|---|---|
| B1 carte « Messages » | corrigé | Après renommage puis effacement, les deux lecteurs voient « Studio du port » ; l'annonceur garde « Awa ». |
| M1 acceptation concurrente | corrigé au niveau du service | Acceptation et refus préparés avant la suppression : refusés (« Cette réservation a déjà une réponse. »), la réservation reste « refusée ». Acceptation HTTP normale : passe. |
| M2 options Région et Ville | corrigé | Après déplacement et effacement : options Douala et Yaounde ; chaque couple région et ville rend son séjour. |
| M3 N+1 avis à donner | corrigé pour l'essentiel | De 2 à 8 séjours : `addresses` 4 puis 4 ; total 39 puis 41. Reste m7. |
| m1 liste du back-office | corrigé | `addresses` 0 puis 0, `users` 1 puis 1. |
| m2 documentation | corrigé | Une seule question en tête ; la phrase sur la conversation est exacte depuis B1. |
| m4 commentaire | corrigé | Replacé au-dessus de l'onglet « Réservations ». |

Verrous et autres chemins de réponse : `answer` et `update` verrouillent puis relisent le statut ; `request` et `withdraw` lisent sous verrou ; `block` passe par le verrou de l'annonce. Aucune régression observée dans les tests ci-dessus.

Mineurs ouverts : 5
- m7 (reste de M3). `Modules/Offer/app/Lists/MyReviewsListing.php:111-118` ne charge pas `country` : une requête `countries` de plus par carte (6 pour 2 séjours, 12 pour 8).
- m8. `BookingService::cancel()` ne relit pas le statut. Une annulation préparée avant le retrait remplace « refusée » par « annulée » (rejoué au niveau du service). Aucune réservation acceptée n'en résulte.
- m3 (adresse partagée) : laissé, noté. m5 (code sans appelant) : inchangé. m6 (BILAN) : à la clôture, non vérifié.

Ne couvre pas, en plus des réserves du premier passage :
- Concurrence à deux connexions. La base locale est en MariaDB 11.8.6, lecture répétable, `innodb_snapshot_isolation=1`. D'après ce réglage (déduction, non rejouée), une réponse qui attend le verrou après avoir déjà lu peut finir en erreur 500 (« Record has changed since last read ») au lieu du message prévu ; rien ne serait écrasé. `answer` lit l'annonce avant de la verrouiller, comme avant ce livrable.
- Sans ce réglage, `sameDayPendingVisits`, `overlappingPending` et `conflicts` lisent sans verrou (comportement antérieur, non rejoué).
- MariaDB n'a pas été réinterrogée sur les données à ce passage.
