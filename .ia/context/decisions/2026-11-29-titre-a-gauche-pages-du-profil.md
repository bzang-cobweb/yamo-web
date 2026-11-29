Remplace : 2026-11-29-titre-de-modale-a-gauche.md

# `2026-11-29` — App : toutes les pages ouvertes depuis le menu du profil ont le titre de la barre du haut à gauche

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-29 : « toutes les pages des liens du menu profil doivent
  aligner le titre de la barre du haut à gauche ».
- **Ce qui est retenu** :
  - `ProfileScreenShell` aligne le titre à gauche par défaut (`titleAlign`, `left`). La propriété `modal` disparaît :
    elle ne servait qu'à cet alignement.
  - Sont concernés les formulaires du profil et la page du code (comme avant), les sous-menus
    (`/profile/menu/[menu]`) et les listes (`/profile/lists/[list]`), y compris une liste de favoris avec son menu ⋮.
  - `BackHeader` garde `center` par défaut. Les pages hors du profil (fiche d'un membre, calendrier, partenaires,
    notifications, filtres) ne changent pas.
- **Motif** : la demande, et une seule présentation pour tout ce qui part du profil.
- **Portée** : app (`features/auth/screens/ProfileFormScreen.tsx`, `CodeScreen.tsx`, `ProfileListScreen.tsx`).
- **Corollaires** : les formulaires ouverts depuis une offre (demande, avis) passent par le même cadre et ont aussi le
  titre à gauche, comme avant.
- **Tranché par** : l'humain (demande dans le chat)
