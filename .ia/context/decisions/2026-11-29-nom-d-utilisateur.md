# `2026-11-29` — « Prénom d'usage » devient « Nom d'utilisateur », champ sans libellé affiché

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-29 : « enlever la label pseudonyme du formulaire et renommer
  par username. renommer prénom d'usage par username ».
- **Ce qui est retenu** :
  - **Le lien du menu et le titre du formulaire** (`auth::mobile.profile.preferredName`) : « Nom d'utilisateur »
    (en : « Username », de : « Benutzername »).
  - **Le champ `name`** du formulaire `auth.profile.preferred-name` : sans libellé affiché (`hideLabel()`), avec
    « Nom d'utilisateur » en placeholder.
- **Motif** : la demande.
- **Décidé seul** : « username » se dit « Nom d'utilisateur » en français, puisque l'app est en français.
- **Portée** : serveur (`Modules/Auth/app/Forms/PreferredNameForm.php`, `lang/*/mobile.php`).
- **Corollaires** :
  - Le libellé `auth::user.name` (« Pseudonyme ») ne change pas. Il sert encore dans « Mes informations » et au
    back-office.
  - La clé de menu `preferred-name` garde son nom.
- **Tranché par** : l'humain (demande dans le chat)
