# `2026-11-30` — « Bon retour » a pour titre « Se connecter »

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-30 : « ajouter titre se connecter sur page login avec
  cookie » : l'étape « Bon retour », quand l'appareil se souvient du dernier compte.
- **Ce qui est retenu** : la barre du panneau affiche « Se connecter » (`auth.panel.signIn`) à l'étape « Bon retour ».
  La page du code qui en découle garde ce titre, comme le code garde celui de la connexion (décision
  2026-11-30-code-garde-le-titre-de-connexion).
- **Motif** : la demande. Toutes les étapes du panneau ont désormais un titre.
- **Portée** : app (`features/auth/components/AuthFlow.tsx`).
- **Corollaires** : aucun autre.
- **Tranché par** : l'humain (demande dans le chat)
