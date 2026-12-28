RAPPORT QA — recherche d'une location meublée par dates (specs/2026-12-28-recherche-par-dates.md)
Go : oui (GO borné)

Base du verdict (rejoué le 2026-12-28, arbres non commités ; web sur HEAD 1be17311)
- `ddev exec php artisan test --compact` OfferDateSearchApiTest + OfferFiltersApiTest : 22 tests, 199 assertions, verts (SQLite).
- Pint `--test` sur les fichiers PHP touchés : passe.
- Mobile : `npx jest --maxWorkers=2 src/features/list src/features/form` : 39 suites, 228 tests, verts ; `npx tsc --noEmit` : 0 ;
  eslint sur les fichiers touchés : 0 erreur, 1 avertissement (`View` inutilisé, ligne d'import non modifiée).
- MariaDB 11.8.6, transaction annulée : 14 annonces (min_days absent, null, "", 4, "4", 5, 7, "10" ; séjour accepté ; jour bloqué ;
  demande en attente ; départ le jour de l'arrivée ; arrivée le jour du départ ; jour bloqué le jour du départ). Le filtre du domaine
  et `conflicts()` + durée minimum donnent le même résultat pour les 14.
- `OfferBrowseListing::validFilters` (CM, 2027-03-01/05) : tableaux, texte libre, "tomorrow", 30 février, date avec heure :
  rejetés sans erreur serveur ; arrivée à J+365 acceptée, départ à J+366 rejeté.

Critères
1. Champs avec « Location meublée » seule, sinon cachés et sans effet : OK (test serveur furnished+sale et aucun type ; jest).
2. Nuit prise ou bloquée, arrivée le jour d'un départ : OK (test + MariaDB).
3. Durée minimum, demande en attente : OK (test + MariaDB).
4. Annonce trouvée = réservable : OK (test : envoi réel de la demande sur 4 annonces ; lecture : mêmes `conflicts()`, mêmes bornes,
   même pays donc même « aujourd'hui »).
5. Une seule date demandée ; « Effacer les filtres » vide les deux : OK. La première moitié est rejouée (jest) ; « Effacer les
   filtres » est seulement lu dans le code (`clear()` ne garde que les filtres fixes et obligatoires), aucun test avec des dates.
6. SQLite = MariaDB, pas de requête par annonce : OK (test du nombre de requêtes 1 vs 5 annonces, sur SQLite ; MariaDB ci-dessus).
7. FR / EN / DE : OK (libellés et aide dans rental.php, `periodMissing` dans mobile.php ; libellés vérifiés par test).

Ne couvre pas
- Simulateur ou appareil : aucun rendu réel, notamment le calendrier ouvert par-dessus le panneau des filtres (FilterSheet, deux
  panneaux superposés). Jest monte `FilterScreen`, pas `FilterSheet`.
- La liste HTTP complète sur MariaDB (seule la requête de filtre du domaine y a été jouée), ni le nombre de requêtes sur MariaDB.
- Les suites complètes web et mobile ; le changement de pays ; le passage de minuit.
- Modules/Partner/.../AddPartnerToConversation.php, storage/junit.xml, .claude/skills/une-seule-fois (ignorés).

Bloquants : 0

Majeurs : 0

Mineurs : 4
- Écart avec la section 1 du contrat (connu) : « les annonces d'un autre membre » n'ont aucun filtre (`MemberOffersListing::filters()`
  ne sert que `member`, `applyFilters` vide), les dates n'y sont donc pas. Aucun des 7 critères ne le demande. À faire accepter par
  l'humain et corriger dans le contrat, ou à développer.
- App, erreur périmée (lu dans le code, non rejoué) : arrivée seule, « Appliquer » (erreur sous Départ), puis « Effacer » sous
  Arrivée : « Choisissez aussi cette date. » reste sous Départ, car `change()` ne retire que l'erreur du champ modifié
  (FilterScreen.tsx, `setErrors`). Elle disparaît au prochain « Appliquer ».
- Arrivée possible à J+365, alors qu'aucun départ ne l'est : calendrier du départ entièrement grisé. « Réserver » a les mêmes bornes.
- Dates choisies puis devenues passées (app restée ouverte) : le serveur ignore l'arrivée, donc la période, alors que l'app les
  affiche encore comme filtres. Conforme au contrat (« une date invalide ou passée est ignorée »), mais invisible pour le client.

Remarque : `.ia/context/decisions/2026-12-28-recherche-par-dates.md` est apparu pendant la vérification ; il n'a pas été examiné.
