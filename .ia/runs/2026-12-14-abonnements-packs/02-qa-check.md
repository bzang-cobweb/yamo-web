RAPPORT QA — 2026-12-14-abonnements-packs
Go : oui (avec 1 écart majeur à décider/corriger avant livraison)
Base du verdict : rejoué moi-même — suite web complète `ddev artisan test --compact` : 1274 passed (9906 assertions), 0 échec ;
SubscriptionPackTest seul : 3 passed (45 assertions) ; rollback --step=2 puis migrate sur la base locale MariaDB : tables
offers/user_subscriptions/subscriptions identiques avant/après (diff vide), index unique 3 colonnes rétabli au rollback, 2 packs de 1
recréés aux dates des offres 3 et 5 et 3 abonnements rattachés ; composer.json/composer.lock/package.json/package-lock.json
sans modification (git status) ; dépôt mobile : git status vide ; lecture du diff complet (service, politique, trait, modèles,
formulaire, listes, Filament, migrations) ; sonde tinker en transaction annulée pour l'écart majeur ci-dessous.
Ne couvre pas : rendu réel du back-office Filament et de l'app dans un navigateur/simulateur (champ et colonne max_items lus dans le
code, non vus à l'écran) ; vraie concurrence de deux requêtes sur la dernière place (raisonné sur le verrou `lockForUpdate` +
transaction, non rejoué en parallèle) ; traductions de/en au-delà de la lecture ; textes de la doc/registre de décisions.

Critères 1 à 8 : 1 (SubscriptionForm.php, SubscriptionTable.php, migration : défaut 1, unique 4 colonnes, champ masqué pour partner
et forcé à 1) ; 2 et 4 (SubscriptionService::join/packsFor, HasSubscriptionPack, couverts par test_a_pack_holds_up…) ; 3
(SubscriptionPack::extend, plansFor limité à max_items du pack) ; 5 (test partenaires, aucun pack) ; 6 (rejoué) ; 7 ; 8 : tous tenus.

Bloquants : 0

Majeurs : 1
- Une offre qui change de propriétaire (ou de pays) au back-office reste dans le pack de l'ancien compte : aucun hook sur user_id /
  country_id (Modules/Subscription/app/Concerns/HasSubscriptionPack.php:19-23 ne réagit qu'au statut ; formulaire admin
  Modules/Offer/app/Filament/Resources/OfferResource/Schemas/OfferForm.php:122 et :154 les rend modifiables). Preuve rejouée (tinker,
  transaction annulée) : offre 3, user_id changé de 35 à 2 puis save() -> `owner=2 pack=1 packOwner=35`. Conséquences : une offre
  d'un autre compte occupe une place du pack et en reçoit les dates ; l'historique (SubscriptionHistoryListing.php:138-141) lui
  montre les abonnements de l'ancien compte. Contredit « un pack ne couvre que des offres de son compte et de son pays » (contrat).
  Correction suggérée : quitter le pack si user_id ou country_id change.

Mineurs : 5
- Prise d'office du pack gratuit non verrouillée (SubscriptionService.php:147-149 : test `exists()` puis création) : deux offres du
  même compte publiées simultanément peuvent chacune prendre un pack gratuit. Non rejoué.
- Une demande en attente d'une offre sans pack, validée après que l'offre a été dépubliée, ouvre quand même un pack et y place le
  brouillon (SubscriptionService.php:218-224 et 244-267 : aucun contrôle du statut) : le brouillon occupe une place. Pareil pour une
  demande rattachée à un pack que l'offre a quitté entre-temps : le pack est prolongé, l'offre n'en reçoit rien.
- Une offre d'un pack échu ne peut plus entrer dans un autre pack en cours (packsFor renvoie vide dès que subscription_pack_id n'est
  pas nul, SubscriptionService.php:88) ; il faut la dépublier puis la republier, et elle perd alors ses dates. Conforme à « pas de
  changement de pack » mais à savoir.
- Dépublier efface aussi les dates de l'offre (HasSubscriptionPack.php:49-51) : les jours payés restants sont perdus à la
  republication (avant : conservés). Conforme au critère 4, mais changement de comportement à confirmer.
- Un administrateur peut encore saisir starts_at/expires_at d'une offre membre (OfferForm.php:249-257), qui divergent alors du pack
  jusqu'à la prochaine prolongation du pack (comportement d'avant, non traité).
