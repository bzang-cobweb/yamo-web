# Nuit du 2026-11-28 (troisième) — tâche serveur

STATUT : FAIT — points 1 à 8 du contrat `specs/2026-11-28-profil-pages.md` servis et testés, clé `auth.confirmationCode`
ajoutée ; suite entière verte (1052 tests, 7185 assertions ; 1044 avant), Pint propre.

## Commits

- `8504384b` Pages du profil (serveur) : code, textes, tests.
- `3879fa31` Décisions de la nuit (serveur) : `2026-11-28-profil-pages`, `2026-11-28-numero-enregistre-avant-le-code`,
  et une ligne « Remplacée en partie par » en tête de six décisions.
- (ce rapport, commit suivant)

## Fait, par point

1. `GET me/menu/personal` : `icon: null` sur chaque lien (`ProfileMenuService::WITHOUT_ICONS`). Menu principal et
   « Confidentialité » inchangés.
2. `auth.profile.personal` : plus de champ `name` ; un `name` envoyé est ignoré.
3. `navigation_title` : e-mail « Adresse e-mail », téléphone « Changer de numéro », mot de passe « Mot de passe »,
   `auth.identity` et `auth.profile.delete-account` le libellé de leur lien (clés existantes de `auth::mobile.profile`).
4. `auth.profile.phone` : plus de sous-titre ; aide « Un code vous sera envoyé par SMS à ce numéro. ».
5. `POST me/phones` : numéro supplémentaire créé `verified_at` nul, puis 202 défi `verify_extra_phone`.
   `POST me/phone` : principal remplacé, `phone_verified_at` nul, puis 202 défi `verify_phone`. Le code juste pose la
   date et libère le numéro chez les autres comptes (`PhoneOwnership::release`). Numéro porté vérifié ailleurs : 422.
6. `auth.profile.residence` : tous les pays (`Country::allOptions()`), régions actives de tous les pays ;
   `users.country_id` jamais touché (testé).
7. `auth.identity` : plus de note, type en `select`, tous les pays ; `users.country_id` inchangé (testé).
8. `auth.profile.delete-account` : ni titre ni sous-titre, `notice` = l'avertissement entier.

Texte : `auth.confirmationCode` dans `Modules/Auth/lang/{fr,en,de}/mobile.php` (Code de confirmation / Confirmation
code / Bestätigungscode).

## Écarts au contrat

- Point 5, unicité de `users.phone` : si un **autre compte porte le numéro comme principal** sans le tenir (non
  vérifié, ou compte inactif), `POST me/phone` ne peut pas l'enregistrer avant le code. Dans ce seul cas, ancien
  comportement : défi `change_phone`, le numéro n'est enregistré (vérifié) qu'à la validation du code. L'app reçoit
  le même 202 ; le numéro n'apparaît pas dans la liste avant le code dans ce cas.
- Ajout sans demande : `POST me/phone` refuse aussi un numéro supplémentaire vérifié d'un autre compte (avant, seul
  le principal était regardé).
- Les défis envoyés après `POST me/phone`/`me/phones` ont désormais pour `purpose` `verify_phone`/`verify_extra_phone`
  (au lieu de `change_phone`/`add_phone`) ; la réponse de `POST auth/codes/verify` reste l'utilisateur.

## Décisions

- `.ia/context/decisions/2026-11-28-profil-pages.md`
- `.ia/context/decisions/2026-11-28-numero-enregistre-avant-le-code.md`

## Tests adaptés (nouveau comportement demandé seulement)

`UserPhonesApiTest` (numéro présent non vérifié avant le code ; il reste non vérifié si le code est refusé),
`VerificationCodesApiTest` (numéro principal enregistré avant le code ; titres de page, plus de sous-titre du
téléphone), `ContactVerificationApiTest`, `AccountDeletionApiTest`, `IdentityApiTest`, `PanelAndProfileApiTest`
(le formulaire personnel ne prend plus le pseudonyme), `ProfileFormsApiTest` (indices des champs),
`ProfileMenuApiTest`, `ResidenceApiTest`, `EmergencyContactApiTest` (icônes nulles). `UnverifiedPhoneTest` et
`RecycledPhoneTest` passent sans changement (cas du principal porté ailleurs). Nouveau : `ProfilePagesApiTest`
(8 tests).

## Non vérifié

- Aucun essai contre l'app mobile ni l'API locale à la main : seulement les tests Feature.
- Le titre (au-dessus du formulaire) de `auth.identity` est gardé, en plus du titre de page.
