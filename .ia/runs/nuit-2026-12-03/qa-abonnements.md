RAPPORT QA — 2026-12-03-abonnements
Go : oui (avec réserve sur le critère 5, Pint, voir Majeur)
Base du verdict : rejoué moi-même
- `ddev exec php artisan test --compact` : 1132 passed (8140 assertions), 0 échec. Module seul : 6 passed (75 assertions).
- `ddev exec php artisan migrate:status` : 2026_12_13_090000_add_subscription_settings et 2026_12_13_100000_create_subscriptions_table « Ran » (lot 103). Les deux `down()` sont réversibles (dropIfExists / dropColumn).
- `pint --test` sur le dépôt entier : échoue, sur 13 fichiers de `packages/form/` et `tests/Feature/Form/` + `tests/Concerns/MakesFormUploads.php`. Aucun n'est dans 7da61ee1 ni 915e7e96 (`git diff --name-only 7da61ee1~1 915e7e96 | grep tests/Feature/Form` vide ; dernier commit touchant ces tests : 1da5c21d, antérieur). `pint --test Modules/Subscription Modules/Offer Modules/Partner Modules/Auth app database lang` : PASS, 752 fichiers.
- Mobile : `git -C /Users/bertrandzang/home/private/yamo/mobile status --short` : 0 ligne. Les deux commits ne touchent que le dépôt web.
- Lecture du code (fichier : rôle) :
  1. SubscriptionService.php `request` : montant 0 -> `validate(... notify:false)`, ligne `subscriptions` créée en `pending` puis passée à `validated`, `amount` 0, `currency` null ; tests SubscriptionTest.php:84.
  2. Prix > 0 : ligne pending, référence `STAY-XXXXXX` (`Subscription::newReference`, boucle d'unicité + index unique en base), notification `REQUESTED` aux `subscriptionOwners()`, période inchangée ; `OfferPolicy::extend` refuse si `pendingSubscription() !== null` (donc 403 sur la 2e demande, test ligne 138) ; `ExtendAction::apply` retire l'action et pose le compteur « pending_detail » avec la référence, lien vers la notification. `request` verrouille la cible (`lockForUpdate`) et rend l'en-attente existant : pas de double abonnement en attente.
  3. Back-office : `validate` / `refuse` sortent si non `isPending()` ; `SubscriptionPolicy::update` exige `isPending()` + `subscriptions.update`, `viewAny` exige `subscriptions.view`, create/delete interdits ; l'action Refuser a un motif `->required()` (SubscriptionTable.php:122) ; actions visibles seulement si `can('update')`.
  4. Partenaire : route `POST partners/{partner}/extend` avec `->can('extend')` ; `PartnerPolicy::extend` passe par `admin()` -> `hasAdmin` (un simple membre : 403, test ligne 191) ; `Partner::subscriptionOwners()` = utilisateurs pivot `is_admin = true`.
  - Autorisation offre : `OfferPolicy::owns` (propriétaire + pays courant, sinon 404) ; le propriétaire seul est notifié (`Offer::subscriptionOwners` = l'auteur).
  - Textes : `subscription.php` a 59 entrées dans fr, en et de ; réglages (4 occurrences) dans les trois langues ; permissions : voir Mineur.

Ne couvre pas : parcours dans un navigateur ou dans l'app mobile (affichage réel du compteur et de l'action) ; envoi réel des e-mails et SMS ; rendu visuel de la ressource Filament (seulement les tests Livewire du module) ; concurrence réelle de deux validations simultanées au back-office ; contenu des fichiers de langue au-delà du décompte de clés et de la présence du préfixe ; création du rôle / des permissions en base de production (seulement RoleSeederTest dans la suite).

Bloquants : 0

Majeurs : 1
- Critère 5 « Pint propre » non tenu au sens strict : `ddev exec vendor/bin/pint --test` sort en erreur (13 fichiers de `packages/form/*`, `tests/Concerns/MakesFormUploads.php`, `tests/Feature/Form/*`). Écart antérieur aux livrables (hors des deux commits) ; le code du chantier est propre. À traiter à part (commit de mise en forme) ou à acter comme hors périmètre.

Mineurs : 2
- `SubscriptionService::validate` teste `isPending()` sur le modèle déjà chargé, sans verrou ni relecture : deux administrateurs qui valident le même abonnement au même instant pourraient prolonger deux fois. Risque faible (la policy et l'action sont cachées une fois traité, mais pas à la même seconde) ; à durcir par une transaction avec `lockForUpdate` sur l'abonnement.
- Permissions : le comptage `grep -c subscription` sur `Modules/Auth/lang/{fr,de}/permission.php` donne 1 et sur `en` 3 ; probablement un simple effet de formatage (clés sur une ligne ou plusieurs), non vérifié clé par clé. À confirmer que `subscriptions.view` et `subscriptions.update` existent bien dans les trois langues.
