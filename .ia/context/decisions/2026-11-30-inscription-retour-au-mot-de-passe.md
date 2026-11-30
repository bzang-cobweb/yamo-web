# `2026-11-30` — L'inscription a une flèche de retour vers le nouveau mot de passe

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-30 : « depuis le formulaire saisissez vos informations il faut
  mettre la flèche de retour sur nouveau mot de passe ».
- **Ce qui est retenu** : à l'étape de l'inscription, la barre du panneau a une flèche de retour. Elle ramène au
  nouveau mot de passe. Le renvoyer réutilise le même défi : le serveur remplace le mot de passe retenu dans le défi
  (`SessionService::open`, qui ne ferme pas le défi d'une inscription), puis l'inscription revient.
- **Motif** : la demande. On peut corriger son mot de passe avant de créer le compte.
- **Portée** : app (`features/auth/components/AuthFlow.tsx`). Le serveur ne change pas.
- **Corollaires** : aucun autre.
- **Tranché par** : l'humain (demande dans le chat)
