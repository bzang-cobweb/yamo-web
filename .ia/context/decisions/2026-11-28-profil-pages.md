# `2026-11-28` — Pages du profil : titres de page, sous-menu sans icônes, formulaires retouchés, tous les pays

- **Type** : décision
- **Remplace en partie** : 2026-11-27-menu-profil-icones-sous-menus (icônes des liens de « Informations
  personnelles ») ; 2026-11-28-menu-profil-ligne (le pseudonyme dans `auth.profile.personal`) ;
  2026-11-28-formulaires-profil-simplifies (sous-titre de `auth.profile.phone`, note et sous-titre de
  `auth.profile.delete-account`) ; 2026-11-27-identite-pays-et-type-de-piece (note « non partagé », type en radio,
  pays actifs seuls) ; 2026-11-28-residence-avec-pays (pays et régions des pays actifs seuls)
- **Question posée** : contrat `specs/2026-11-28-profil-pages.md`, section « API et app », points 1 à 4 et 6 à 8
  (demande `specs/todo/2026-11-28-yamo-profil-pages.md`).
- **Ce qui est retenu** :
  - sous-menu `personal` (`GET me/menu/personal`) : chaque lien a `icon: null` (`ProfileMenuService::WITHOUT_ICONS`) ;
    le menu principal et « Confidentialité » gardent leurs icônes ;
  - `auth.profile.personal` : plus de champ `name` ; un `name` envoyé par une ancienne version de l'app est ignoré
    (le pseudonyme se change par `auth.profile.preferred-name`) ;
  - titres de page (`navigation_title`, textes de `auth::mobile.profile`) : `auth.profile.email` « Adresse e-mail »,
    `auth.profile.phone` « Changer de numéro », `auth.profile.password` « Mot de passe », `auth.identity` et
    `auth.profile.delete-account` le libellé de leur lien ;
  - `auth.profile.phone` : plus de sous-titre ; le champ `phone` a l'aide de l'ajout (`auth::phones.form.help`,
    « Un code vous sera envoyé par SMS à ce numéro. ») ;
  - `auth.profile.residence` : `country_id` offre tous les pays (`Country::allOptions()`, même inactifs), `region` les
    régions actives de tous les pays (`PersonalInfoForm::regionOptions(allCountries: true)`) ; `users.country_id`
    n'est jamais touché (c'était déjà le cas, désormais testé) ;
  - `auth.identity` : plus de note sur le pays ; `identity_document_type` en `select` ; le pays de délivrance parmi
    tous les pays ; `users.country_id` inchangé ;
  - `auth.profile.delete-account` : ni titre ni sous-titre ; `notice` = l'avertissement entier
    (`auth::form.delete_account.warning`) ;
  - texte `auth.confirmationCode` dans `auth::mobile` (fr « Code de confirmation », en « Confirmation code »,
    de « Bestätigungscode ») pour la page du code de l'app.
- **Décidé seul (mode nuit)** :
  - les titres de page reprennent les clés existantes de `auth::mobile.profile` (`email`, `changePhone`, `password`,
    `identity`, `deleteAccount`) : aucun nouveau texte ;
  - le titre de `auth.identity` (au-dessus du formulaire) reste : le contrat ne demande que le titre de page ;
  - la résidence offre les régions actives de tous les pays, sans quoi un pays inactif choisi n'aurait aucune région
    et le formulaire (région obligatoire) ne pourrait pas être envoyé.
- **Motif** : demande du 2026-11-28 (pages du profil).
- **Portée** : module Auth (`ProfileMenuService`, `PersonalInfoForm`, `EmailChangeForm`, `PhoneChangeForm`,
  `PasswordForm`, `IdentityForm`, `DeleteAccountForm`, `ResidenceForm`, `lang/*/mobile.php`), module Location
  (`Country::allOptions`), tests `ProfilePagesApiTest`, `ProfileMenuApiTest`, `ProfileFormsApiTest`,
  `PanelAndProfileApiTest`, `IdentityApiTest`, `ResidenceApiTest`, `EmergencyContactApiTest`,
  `AccountDeletionApiTest`, `ContactVerificationApiTest`, `VerificationCodesApiTest`.
- **Corollaires** : la liste des régions de la résidence grandit avec les régions des pays inactifs.
- **Tranché par** : session de nuit
