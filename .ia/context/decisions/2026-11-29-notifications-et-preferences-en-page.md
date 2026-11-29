# `2026-11-29` — App : « Notifications » et « Préférences » s'ouvrent en page, pas en modale

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-29 : « le lien notifications et préférences doivent s'ouvrir
  sur des pages pas sur panel ».
- **Ce qui est retenu** :
  - Le menu servi marque ces deux liens `page: true` (`ProfileMenuKey::opensAsPage()`). Les autres formulaires du profil
    restent dans la modale (décision 2026-11-29-app-formulaire-en-modale).
  - L'app ouvre un formulaire `page` sur la route `/profile/page/[form]`, poussée dans la pile principale. La page a
    la flèche de retour, pas la croix. Son titre est à gauche (décision 2026-11-29-titre-a-gauche-pages-du-profil).
- **Motif** : la demande. Ce sont des réglages qu'on parcourt, pas une saisie ponctuelle.
- **Portée** : web (`Modules/Auth/app/Enums/ProfileMenuKey.php`), app (`src/app/profile/page/[form].tsx`,
  `ProfileMenuLinks.tsx`, `ProfileFormScreen.tsx`, `src/app/_layout.tsx`).
- **Corollaires** : un autre formulaire passe en page en l'ajoutant à `opensAsPage()`, sans changer l'app.
- **Tranché par** : l'humain (demande dans le chat)
