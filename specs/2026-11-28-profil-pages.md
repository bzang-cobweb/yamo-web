# Contrat — Pages du profil : titres, formulaires, numéros enregistrés avant le code, page du code

Validation : non — exécuté en mode nuit le 2026-11-28

## Demande

`specs/todo/2026-11-28-yamo-profil-pages.md` (copie de `~/Downloads/yamo.rtf`, version du 2026-11-28 16:09).

## Ce que j'ai compris

Des retouches des pages du profil livrées dans l'après-midi. Le titre de page d'un formulaire du profil vient de
`navigation_title`, sinon de `title` (`ProfileFormScreen.tsx:79`). Un numéro ajouté ou changé est enregistré tout de
suite, non vérifié ; le code ne sert plus qu'à le vérifier. Les codes du profil s'affichent toujours dans une page
« Code de confirmation », avec une croix à droite et sans bouton d'envoi, jamais dans un panneau.

## Interprétations retenues (décidé seul)

- « Enlever les icônes sur tous les liens » vise le sous-menu « Informations personnelles » seulement (le titre de la
  section) : ses liens sont servis avec `icon: null`. Le menu principal et « Confidentialité » gardent les leurs.
- « Page changer de numéro … on ajoute un numéro même s'il n'est pas confirmé » s'applique à l'ajout (`UserPhoneForm`)
  et au changement du principal (`PhoneChangeForm`) : le numéro est enregistré non vérifié, un code part, le code juste
  pose `verified_at`. La règle de sécurité du 2026-11-28 (décision `2026-11-28-numero-non-verifie`) reste : un numéro
  non vérifié n'identifie pas un compte et cède devant quiconque le prouve par code. Un numéro déjà porté *vérifié* par
  un autre compte reste refusé.
- Identification : la phrase « … sert juste à la sélection de la région … » est recopiée de la résidence ; retenu : la
  liste des pays de délivrance contient tous les pays (même inactifs) et ne touche pas `country_id` de l'utilisateur
  (déjà le cas, vérifié).
- Résidence : le pays du formulaire liste tous les pays (même inactifs), sert à choisir la région et n'est pas
  enregistré sur l'utilisateur (`users.country_id` inchangé).
- Page du code : la croix ferme la page (retour à l'écran d'avant, sans valider) ; pas de flèche retour à gauche.

## API et app

1. Sous-menu `personal` : `icon: null` pour chacun de ses liens.
2. `auth.profile.personal` : plus de champ `name` (le formulaire `auth.profile.preferred-name` reste).
3. Titres de page (`navigation_title`) : `auth.profile.email` « Adresse e-mail » ; `auth.profile.phone` « Changer de
   numéro » ; `auth.profile.password` « Mot de passe » ; `auth.identity` « Identification » (le libellé du lien) ;
   `auth.profile.delete-account` « Supprimer mon compte » (le libellé du lien).
4. `auth.profile.phone` : plus de sous-titre ; le champ `phone` a l'aide de l'ajout (« Un code vous sera envoyé par SMS
   à ce numéro. »).
5. `POST me/phone` et `POST me/phones` : le numéro est enregistré tout de suite (`phone_verified_at` / `verified_at`
   nuls), puis 202 défi de vérification de ce numéro ; le code juste le marque vérifié. Le principal remplacé est
   perdu (comme avant à la validation).
6. `auth.profile.residence` : options de `country_id` = tous les pays ; `users.country_id` jamais modifié par ce
   formulaire.
7. `auth.identity` : plus de note « non partagé » sur le pays ; type de pièce en `select` (au lieu de radio) ; pays de
   délivrance = tous les pays.
8. `auth.profile.delete-account` : pas de titre, pas de sous-titre, `notice` = l'avertissement entier (« Votre compte
   sera désactivé et vos appareils déconnectés… », tout le texte d'aujourd'hui).
9. App : toute étape de code du profil (après un formulaire — `ChallengeFlow` — ou après une action de liste ou du
   menu du haut — aujourd'hui `CodeSheet`) s'ouvre dans une **page** : en-tête titré « Code de confirmation »
   (`auth.confirmationCode`, texte servi par `mobile.php`), une croix à droite qui ferme la page, pas de flèche à
   gauche ; formulaire `auth.code?challenge=` (sans bouton), lien « Envoyer un nouveau code ». Code juste : retour à
   l'écran d'avant, message de succès, rechargement (liste) ou suite (formulaire). Le panneau `CodeSheet` n'est plus
   utilisé par le profil. La connexion (panneau) ne change pas.

## Découpage

- **Serveur** (sous-agent, web) : points 1 à 8, la clé `auth.confirmationCode` (fr « Code de confirmation », en, de),
  tests, décisions.
- **App** (sous-agent, mobile, en parallèle) : point 9, tests, décision.
- **Intégration** (moi) : tests des deux côtés, API locale, qa-check.

## Critères de succès

- Les points 1 à 8 sont servis par l'API locale ; un numéro ajouté ou changé apparaît dans la liste, non vérifié,
  avant toute saisie du code.
- Dans l'app, un code du profil s'ouvre dans une page « Code de confirmation » avec une croix à droite, sans bouton.
- Web : tests verts, Pint propre ; mobile : tsc sans erreur, Jest vert (« Test Suites: » compris).

## Ce que j'ai décidé seul
- Les interprétations ci-dessus (icônes retirées du seul sous-menu « Informations personnelles », numéro enregistré
  avant le code pour l'ajout et le changement, phrase de l'identification recopiée de la résidence, croix sans flèche).
- Serveur : un numéro que porte déjà un autre compte comme principal non tenu (non vérifié, ou compte inactif) n'est
  enregistré qu'au code (l'index unique de `users.phone` l'impose) ; `POST me/phone` refuse aussi un numéro
  supplémentaire vérifié d'un autre compte ; défis `verify_phone` / `verify_extra_phone` ; un `name` envoyé à
  `auth.profile.personal` par une ancienne app est ignoré ; titre gardé au-dessus du formulaire d'identité.
- App : une route `profile/code` (`CodeScreen`) et un registre de promesses (`verifyByCode`) pour tous les codes du
  profil ; `CodeSheet` supprimé ; croix, geste ou retour Android = rien de validé.
- Intégration : la page du mot de passe s'intitule « Mot de passe » (le libellé du lien, « Changer le mot de passe »,
  était servi).

## Ce qui a été fait
- Serveur (web) : `8504384b` (points 1 à 8, textes, tests), `3879fa31` (décisions), `ab425c38` (rapport), `236360eb`
  (titre « Mot de passe »).
- App (mobile) : `957caa0` (page du code) ; décision et rapport dans web `dc2aca13`.
- Preuves : web 1052 tests verts, Pint propre ; mobile tsc propre, 76 suites / 505 tests verts ; API locale :
  sous-menu sans icônes, titres de page, formulaires, numéros ajouté et changé visibles « non vérifié » avant le code ;
  qa-check **GO** (3 mineurs).

## Ce que je n'ai pas vérifié
- Le rendu dans l'app (page du code, croix, geste retour iOS, double retour) : aucun écran vu dans le simulateur.
- Les textes en et de relus ; les courses de concurrence.

## Ce qui reste en suspens
- Un compte connecté peut enregistrer, non vérifié, un numéro libre qui n'est pas le sien : le vrai titulaire
  s'inscrit toujours par SMS, mais ne peut plus le donner comme « autre contact » d'une inscription par e-mail tant
  qu'il est réservé.
- Un numéro supplémentaire vérifié promu principal par « Changer de numéro » perd sa vérification jusqu'au code.
- Un numéro porté non tenu par un autre compte n'apparaît dans la liste qu'après le code.
- Un formulaire ouvert dans un panneau (`ProfileFormSheet`) qui demanderait un code ouvrirait la page dessous (aucun
  aujourd'hui).
