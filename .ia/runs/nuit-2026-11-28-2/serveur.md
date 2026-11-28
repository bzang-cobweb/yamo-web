# Nuit 2026-11-28 (deuxième) — panneau et profil, partie SERVEUR

STATUT : **DONE**

Dépôt `yamo/web`, branche `nuit/2026-11-28-2`. Contrat : `specs/2026-11-28-panneau-et-profil.md`, section « API »,
points 1 à 6. Demande : `specs/todo/2026-11-28-yamo-panneau-profil.md`.

## Commits

- `2a86f1c2` Formulaires : `Form::hidesSubmit()`, servi en `submit.hidden`.
- `379f1575` Panneau et profil (serveur) : points 2 à 6, textes fr/en/de, tests.
- `d640a842` Décisions de la nuit (serveur).
- (ce rapport) dans un commit à part.

Les points 2 à 6 sont dans un seul commit : les fichiers de textes (`lang/*/form.php`, `mobile.php`) et
`routes/api.php`, `VerificationPurpose`, `VerificationController` portent plusieurs points à la fois ; les découper
par chemin aurait laissé des commits intermédiaires rouges.

## Fait, par point

1. **Formulaire sans bouton** — `Form::hidesSubmit(): bool` (faux par défaut) ; `FormResource` sert
   `submit: {label, hidden: true, …submission}` quand il est vrai, la clé `hidden` est absente sinon. Test :
   `FormApiTest::test_a_form_sent_by_its_field_hides_its_button`.
2. **`GET forms/auth.code?challenge=<id>`** — champ `code` `label_hidden: true`, `submit.hidden: true`
   (`submit.label` « Valider »), `title_align: center`. Défi qui attend un code : sous-titre « Nous avons envoyé un
   code à <e-mail masqué>. » / « Nous avons envoyé un SMS au <numéro masqué>. » ; titre « Confirmez qu'il s'agit
   bien de vous » pour `LOGIN`/`REGISTER`, `null` sinon. Sans défi, inconnu, déjà validé : `title` et `subtitle`
   `null`. Tests : `PanelAndProfileApiTest` (3 tests), `UserPhonesApiTest` (code d'une suppression).
3. **Connexion** — `auth.login` « Se connecter ou s'inscrire » / « Continuer » ; `auth.session.password` « Saisissez
   votre mot de passe » ; `auth.session.new-password` « Choisissez votre mot de passe » ; `auth.register` « Saisissez
   vos informations » ; les quatre `title_align: center`. Textes de l'app `auth.panel.signIn`, `auth.panel.signUp`
   (servis par `GET /messages` : `auth.panel.signIn`). Tests : `PanelAndProfileApiTest`, `FormsAndLocalesApiTest`,
   `SignInPanelApiTest`, `RegisterFormApiTest`, `ProfileFormSubmissionApiTest`.
4. **Menu** — chaque lien (menu, sous-menus, liens des autres modules) porte `description: string|null` ;
   `ProfileMenuLinks::addList(..., ?Closure $description = null)`. Nouveau lien `preferred-name` (après `details`),
   formulaire `auth.profile.preferred-name`, envoyé en `PATCH /v1/auth/me/preferred-name`. Lignes et « Non renseigné »
   comme au contrat ; libellés « Adresse e-mail », « Numéros de téléphone », « Identification », « Prénom d'usage ».
   Tests : `PanelAndProfileApiTest` (lignes remplies et vides, `null` ailleurs, pseudonyme), `ProfileMenuApiTest`,
   `IdentityApiTest`, `OfferApiTest`.
5. **Formulaires du profil** —
   - `auth.profile.personal` : `name` en premier champ (facultatif, unique, vide = inchangé) ;
   - `auth.profile.email` : sans titre, sous-titre selon l'état, un seul champ `email`, aide, « Confirmer », plus de
     `current_email` ni de lien ; `POST me/email` avec l'adresse actuelle non vérifiée → 202 défi `verify_email` ;
     déjà vérifiée → 422 `email` ;
   - `auth.profile.phones.create` « Confirmer » ; `auth.profile.phone` sans titre, numéro masqué en sous-titre, plus
     de `current_phone` ni de lien, « Confirmer » ; `auth.profile.password` sans titre, « Confirmer » ;
   - `auth.profile.residence` : `country_id` (select, défaut pays de la résidence sinon pays courant, obligatoire),
     `region` `depends_on: country_id` et `visible_when` sur tous les pays offerts, `zip` facultatif (enregistré vide),
     l'édition préremplit chaque champ ;
   - `auth.profile.emergency-contact` : l'édition préremplissait déjà ; prouvé par un test (contact suisse, espace
     camerounais) ; rien à corriger côté serveur ;
   - `auth.profile.privacy.data` : `POST me/personal-data` → 202 défi `personal_data` vers l'e-mail vérifié ; le code
     validé envoie les données (réponse : l'utilisateur) ;
   - `auth.profile.delete-account` : sans titre, `notice` « Supprimer mon compte ».
   Tests : `ContactVerificationApiTest`, `VerificationCodesApiTest`, `ProfileFormsApiTest`, `ResidenceApiTest`
   (édition d'une résidence d'un autre pays, région d'un autre pays refusée), `EmergencyContactApiTest`,
   `PrivacyApiTest`, `AccountDeletionApiTest`.
6. **Liste `auth.phones`** — `footer: null` ; `header_actions` : « Ajouter un numéro » →
   `{form: 'auth.profile.phones.create', record: ''}`. Principal : « Changer » (form), « Vérifier » (non vérifié,
   `submission` POST `/v1/auth/me/phone/verify`). Supplémentaire : « Rendre principal », « Vérifier » (non vérifié,
   POST `/v1/auth/me/phones/{id}/verify`, nouveau), « Supprimer » (`style: destructive`, `submission.destructive`,
   POST `/v1/auth/me/phones/{id}/deletion`, nouveau) ; plus de `delete` sur la carte. Les deux routes : 202
   `{challenge, channel: 'sms', destination}`, 404 pour le numéro d'un autre compte, `throttle:auth-codes`. Le code
   validé marque vérifié (et libère le numéro chez qui ne l'avait pas vérifié) ou retire le numéro ; réponse :
   l'utilisateur. Tests : `UserPhonesApiTest` (4 nouveaux).

## Écarts au contrat

- **`POST me/personal-data`** : le code part **toujours à l'e-mail vérifié** ; sans e-mail vérifié, 422 sur `email`
  sans code (pas de repli sur le téléphone). Les données ne partent qu'à une adresse vérifiée : un code au téléphone
  n'aurait rien pu déclencher. Décision `2026-11-28-mes-donnees-par-code`.
- **Formulaire `auth.profile.preferred-name`** : route non nommée au contrat, choisie : `PATCH /v1/auth/me/preferred-name`
  (servie dans `submit`, l'app n'a pas à la connaître).
- **Purposes de défi** ajoutés : `verify_extra_phone`, `remove_phone`, `personal_data` (le contrat ne nommait que
  `PERSONAL_DATA`) ; invisibles pour l'app (elle ne voit que `challenge/channel/destination`).
- Rien d'autre : noms de clés, routes et formes de réponse du contrat tenus.

## Décisions prises seul

`.ia/context/decisions/` : `2026-11-28-formulaire-sans-bouton`, `2026-11-28-menu-profil-ligne`,
`2026-11-28-formulaires-profil-simplifies`, `2026-11-28-residence-avec-pays`, `2026-11-28-mes-donnees-par-code`,
`2026-11-28-numeros-depuis-les-cartes`. Principaux points :
- la destination d'un défi du profil n'est montrée qu'au compte lui-même dans `auth.code` ;
- `auth.profile.phone` perd aussi son lien « Renvoyer le code » (« Vérifier » est sur la carte) ;
- « Supprimer » un numéro sans confirmation (le code en tient lieu) ; `DELETE me/phones/{id}` gardée pour les
  anciennes versions de l'app ;
- vérifier un numéro supplémentaire prouvé entre-temps par un autre compte : refusé sur `code` ;
- `auth.login` garde son sous-titre ; titre de la liste des numéros aussi renommé « Numéros de téléphone » ;
- NPA vide de la résidence enregistré `''` (colonne non nulle, aucune migration) ;
- cause retenue du « formulaire de résidence vide » : région hors du pays courant sans option, et 422 sans pays
  courant ; aucun défaut serveur trouvé pour le contact d'urgence.

## Non vérifié

- Le rendu dans l'app (agent mobile en parallèle) : `submit.hidden`, `header_actions` de `auth.phones`, réponse défi
  d'une action de carte, `visible_when` multi-valeurs de la région.
- `openapi.json` non régénéré : `ddev composer openapi` échoue (`UnknownType` dans `NotificationResource`,
  `OfferCardTitle` — antérieurs — et `ProfileMenuService`, dont le type de retour a seulement gagné `description` :
  non vérifié si l'erreur existait avant) et le fichier commité est déjà très en retard (8 000 lignes de
  différence) ; fichier remis tel quel.
- `pint --dirty` propre ; `pint --test` global signale 14 fichiers antérieurs non touchés (paquet form, tests Form).

## Tests

`ddev artisan test --compact` : **1044 tests verts** (7093 assertions). Nouveaux : `PanelAndProfileApiTest` (8),
`UserPhonesApiTest` (+4), `ResidenceApiTest` (+2), `EmergencyContactApiTest` (+1), `FormApiTest` (+1),
`ContactVerificationApiTest` (2 réécrits), `VerificationCodesApiTest` (1 réécrit).
