RAPPORT QA — contrat 2026-12-24 « Une annonce supprimée ou restaurée par l'équipe » (code non commité, HEAD f6d3fb28)

Go : oui (0 bloquant). Le majeur est à corriger ou à faire arbitrer avant livraison.

Base du verdict : ce que j'ai rejoué moi-même.

Suites, sur SQLite, toutes vertes :
- `ddev exec php artisan test Modules/Offer/tests/Feature/Filament` : 46 tests, 486 assertions (dont OfferTeamRemovalTest).
- `… Modules/Offer/tests/Feature/Api/OfferRemovalTest.php` : 12 tests, 82 assertions.
- `… Modules/Auth` : 429 tests, 3366 assertions.
- `… Modules/Subscription` : 93 tests, 1430 assertions.
- `vendor/bin/pint --test` sur les 17 fichiers PHP du contrat : PASS.

Essai sur MariaDB (transaction annulée, notifications et e-mails simulés), une annonce par statut :
- publiée et brouillon reviennent en brouillon, archivée et désactivée gardent leur statut ;
- un seul fil, deux lignes, deux alertes ; supprimer ou restaurer deux fois n'ajoute rien ;
- aucune annonce restaurée n'est visible des autres ; 0 mesure restante après l'annulation.

Essais jetables (SQLite, supprimés ensuite) :
- Par lot, supprimer puis restaurer : les 4 statuts, annonceur suspendu (fil de 2 lignes, 0 alerte), supprimé (aucun fil), annonce de la personne qui agit (aucun fil). Conforme aux deux tableaux.
- Enregistrer la page après « Restaurer », avec une annonce valide, pour les 4 statuts : aucune erreur, le statut ne change pas.
- fr, en, de : messages, objets, SMS et confirmations traduits. Un titre présent seulement en français est repris tel quel pour un annonceur de. Le HTML du titre est échappé dans l'e-mail.
- Échec provoqué sur une annonce d'un lot : elle reste en place, son annonceur ne reçoit rien, l'autre est supprimée.
- Effacement réel par `OfferPurgeService` (base de test) : le fil reste lisible par l'API, titre compris ; la réponse du membre se lit sur la fiche du compte.
- Droits : sans `offers.delete`, « Restaurer » est absent ; avec `offers.view` et `offers.delete`, la restauration passe.
- Requêtes à l'ouverture des confirmations par lot (2 puis 10 annonces) : restauration 9 et 9 ; suppression 15 et 23, l'écart venant du contrôle des réservations acceptées par la policy, déjà présent avant.
- Fil neuf après une suppression par l'annonceur : lisible par l'API, menu « Voir l'annonce » présent.

Bloquants : 0

Majeurs : 1
- Mise en avant en pause (annonceur suspendu) perdue sans que ce soit dit. `Modules/Offer/app/Models/Offer.php:892` (`runningPromotionEnd`) s'appuie sur `SubscriptionPack::isRunning()` (`expires_at >= aujourd'hui`), qui ignore la pause.
  - Reproduire : mettre une annonce dans un pack « À la une » finissant dans 3 jours, suspendre l'annonceur, avancer de 10 jours, supprimer au back-office.
  - Constaté : `isPaused()` vrai, `runningPromotionEnd()` nul. Le message du fil n'a pas la ligne de la mise en avant. La confirmation s'appuie sur la même méthode, donc ne l'annonce pas non plus (déduit du code). Les jours restants, que la suspension devait conserver, sont perdus.
  - Variante, date pas encore passée : la date annoncée est l'ancienne fin (« 13 janv. 2027 » avec `isPaused()` vrai), alors que le pack est arrêté.
  - La règle « en cours » existait déjà dans l'app avant ce changement ; le back-office et le message la reprennent. À arbitrer si « en cours » exclut volontairement la pause.

Mineurs : 4
- Fil resté « Supprimée » pour une annonce restaurée sans prévenir (`Modules/Offer/app/Services/OfferModerationService.php:89-93` : `offerRestored` n'est appelé que si l'annonceur est à prévenir, lui seul ferme le fil).
  - Reproduire : supprimer au back-office, supprimer le compte de l'annonceur, restaurer l'annonce.
  - Constaté : annonce restaurée, `ended_at` nul, pastille « Supprimée ». Après restauration du compte et nouvelle suppression : 2 fils ouverts pour la même annonce, donc le compteur de l'onglet « Mesures » compte 2.
  - Même cause attendue (non essayé) quand la personne de l'équipe restaure sa propre annonce supprimée par un collègue.
- L'onglet « Mesures » disparaît après restauration quand le membre n'a pas d'autre mesure (`Modules/Auth/app/Filament/Resources/UserResource/Schemas/UserForm.php:219,223` : seules les suppressions non restaurées comptent). Constaté : présent après suppression, absent après restauration. Le fil et les réponses restent accessibles par « Messages » en haut de la fiche. Le point « À confirmer 1 » du contrat dit « l'équipe y retrouve le fil et les réponses » : à confirmer.
- Une fois l'annonce effacée, `offer_id` devient nul (constaté) : d'après le code, le fil sort alors du filtre « Concerne : Offres » de « Messages » (`Modules/Offer/app/Providers/OfferServiceProvider.php:260`, `whereNotNull('offer_id')`). Tout fil de suppression non restaurée finit ainsi. Il reste lisible.
- Couverture de `Modules/Offer/tests/Feature/Filament/OfferTeamRemovalTest.php` :
  - `test_the_page_saved_after_a_restore_does_not_publish_it_again` n'enregistre jamais : il vérifie seulement l'état du formulaire.
  - « Qui supprime » n'est testé qu'une par une, alors que le critère demande aussi « par lot ».
  - Aucun cas de droits, de langue fr ou de, de pack en pause, ni d'échec au milieu d'un lot.
  - Les comportements non testés que j'ai essayés sont conformes, sauf le pack en pause.

Ne couvre pas :
- Les écrans (étape 5 du contrat) : rien vérifié en navigateur ni dans l'app mobile ; l'infobulle, la mise en page des confirmations et le bouton « Restaurer » par lot n'ont pas été vus.
- Deux personnes de l'équipe agissant en même temps : le verrou de `reread` n'a pas été éprouvé avec deux connexions.
- L'envoi réel des e-mails et SMS, et la file.
- La documentation : relue contre le comportement (`docs/annonce-supprimer-archiver.md`, `docs/blocage-et-suspension.md`), aucune affirmation fausse relevée ; la grille complète de `bza-dev:documentation` (corpus entier) n'a pas été déroulée.
- Les autres suites (Partner, Conversation, reste d'Offer).
- Des modifications d'une autre session sont apparues dans l'arbre pendant la vérification (`Booking.php`, `BookingSpaceMenu.php`, `ReceivedBookingListing.php`, deux tests de réservation, `docs/avis.md`, `docs/reservations-cartes.md`, des décisions `.ia`) : non vérifiées. Le verdict vaut pour les fichiers du contrat à l'heure de cet essai.
- `AddPartnerToConversation.php`, `storage/junit.xml`, `storage/media-library/` : hors périmètre.

Observation hors contrat : l'e-mail de restauration rend en lien cliquable une syntaxe `[texte](url)` écrite dans le titre de l'annonce. L'e-mail part à l'auteur du titre.
