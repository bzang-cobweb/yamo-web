# `2026-11-30` — « Préférences » : l'apparence de l'app

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-30, à la question des réglages à ajouter dans « Préférences »
  (apparence, pays de l'app, langue des annonces) : « ajoute l'apparence ».
- **Ce qui est retenu** :
  - « Préférences » (`auth.profile.preferences`) propose, après la langue, « Apparence » : « Comme le téléphone »
    (`system`, par défaut), « Claire » (`light`), « Sombre » (`dark`). Textes en fr, en et de.
  - Le choix est gardé sur le compte (`users.appearance`, migration `2026_12_10_100000_add_appearance_to_users`) et
    servi avec lui (`UserResource.appearance`) : il suit le membre d'un appareil à l'autre. Facultatif à l'envoi : sans
    valeur, le réglage en place est gardé.
  - L'app l'applique à tout l'écran (`Appearance.setColorScheme`, `shared/theme/appearance.ts`) dès que le compte est
    connu ou change ; déconnectée, elle suit le téléphone.
- **Motif** : la demande. L'app avait déjà un thème sombre, mais il suivait toujours le téléphone.
- **Portée** : web (`PreferencesForm`, `PreferencesService`, `UserResource`, `User`, migration, `lang/*/form.php`) ;
  app (`shared/theme/appearance.ts`, `AuthProvider`, `types`).
- **Corollaires** : le pays de l'app et la langue des annonces, aussi proposés, ne sont pas ajoutés.
- **Tranché par** : l'humain (choix dans le chat)
