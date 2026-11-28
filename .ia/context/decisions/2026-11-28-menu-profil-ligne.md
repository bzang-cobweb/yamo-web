Remplacée en partie par : 2026-11-28-profil-pages.md (`auth.profile.personal` ne prend plus le pseudonyme)

# `2026-11-28` — Une ligne grise sous chaque lien du menu du profil ; « Prénom d'usage »

- **Type** : décision
- **Question posée** : contrat `specs/2026-11-28-panneau-et-profil.md`, section « API », point 4 et point 5
  (`auth.profile.personal`).
- **Ce qui est retenu** :
  - chaque lien du menu et des sous-menus porte `description: string|null`, la ligne grise sous le libellé ;
    `ProfileMenuLinks::addList` prend une fonction `description` facultative (les liens des autres modules : `null`) ;
  - lignes : « Mes informations » prénom et nom ; « Prénom d'usage » le pseudonyme ; « Adresse e-mail » l'e-mail
    masqué (+ « · non vérifiée ») ; « Numéros de téléphone » le numéro principal masqué (+ « · non vérifié ») ;
    « Changer le mot de passe » `••••••••` ; « Adresse de résidence » « Ville, Pays » ; « Contact d'urgence » son
    téléphone masqué ; « Identification » « Pays · type de pièce ». Sans valeur : « Non renseigné » (« Not provided »,
    « Nicht angegeben ») ; les autres liens : `null` ;
  - nouveau lien `preferred-name` « Prénom d'usage » (après `details`), formulaire `auth.profile.preferred-name`
    (`PATCH /api/v1/auth/me/preferred-name`) : le seul pseudonyme `name`, prérempli, facultatif (vide : inchangé),
    unique ; `auth.profile.personal` le prend aussi, en premier champ ;
  - libellés : « Adresse e-mail » quel que soit le compte (plus « Ajouter / Changer d'adresse e-mail »),
    « Numéros de téléphone » (lien et titre de la liste), « Identification ».
- **Décidé seul (mode nuit)** :
  - « Pseudonyme » = la colonne `name` existante (décision 2026-11-15-name-pseudonyme-unique), toujours remplie :
    la ligne de « Prénom d'usage » l'affiche donc toujours ;
  - « Mes informations » sans prénom ni nom : « Non renseigné » ;
  - identification : ce qui est renseigné (pays seul, ou type seul) ; rien : « Non renseigné » ;
  - icône de « Prénom d'usage » : `person.crop.square` / `face` ; bouton « Confirmer ».
- **Motif** : voir la valeur actuelle sans ouvrir chaque formulaire, masquée comme partout (décision
  2026-11-27-email-telephone-masques).
- **Portée** : module Auth (`ProfileMenuKey`, `ProfileMenuService`, `ProfileMenuLinks`, `ProfileMenuController`,
  `PreferredNameForm`, `PreferredNameController`, `UpdatePreferredNameRequest`, `PersonalInfoForm`,
  `PersonalInfoService`, route `me.preferred-name.update`, `lang/*/mobile.php`, `lang/*/phones.php`), tests
  `PanelAndProfileApiTest`, `ProfileMenuApiTest`, `ProfileFormsApiTest`, `IdentityApiTest`, `OfferApiTest`.
- **Corollaires** : le menu fait quelques requêtes de plus (résidence, contact d'urgence, pays de l'identification).
- **Tranché par** : session de nuit
