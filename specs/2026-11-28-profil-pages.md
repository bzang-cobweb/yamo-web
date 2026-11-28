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
