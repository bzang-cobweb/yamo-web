Remplacée par : 2026-11-29-titre-a-gauche-pages-du-profil.md

# `2026-11-29` — App : le titre d'une modale est aligné à gauche par défaut

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-29 : « garder le titre de la modale aligné à gauche
  (normalement modal titre par défaut à gauche sauf si on passe une propriété genre center ou right) ».
- **Ce qui est retenu** :
  - `BackHeader` accepte `titleAlign` (`left`, `center`, `right`). La valeur par défaut est `center`.
  - `ProfileScreenShell` accepte `modal`. Une page de modale a son titre à gauche, sauf si un `titleAlign` est donné.
  - Le formulaire du profil et la page du code (le groupe `profile/(modal)`) passent `modal`.
  - **Titre à gauche** : il s'aligne contre la marge du contenu (24), ou après la flèche quand elle est là.
  - Les autres pages (listes, sous-menus) gardent leur titre centré.
- **Motif** : la demande. C'est aussi la présentation habituelle d'une modale.
- **Portée** : app (`shared/components/BackHeader.tsx`, `features/auth/screens/ProfileFormScreen.tsx`, `CodeScreen.tsx`).
- **Corollaires** : aucun autre.
- **Tranché par** : l'humain (demande dans le chat)
