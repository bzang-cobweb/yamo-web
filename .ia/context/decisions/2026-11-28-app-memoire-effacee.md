# `2026-11-28` — App : la mémoire de l'appareil est effacée à la suppression du compte ou quand une information gardée change

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-28, à la question de la durée de vie du « cookie » :
  « effacer à la suppression ou au changement de l'un des infos qu'il stocke ».
- **Ce qui est retenu** :
  - la mémoire (`yamo.auth.last-sign-in`) garde désormais l'identifiant du compte (`user_id`) ;
  - **suppression du compte** : la suite `sign-out` (qui suit la suppression du compte) efface la mémoire si elle est
    celle de ce compte, avant la déconnexion (`forgetLastSignInOf`, dans `after-success.ts`) ;
  - **changement** : à chaque compte reçu (profil enregistré, compte relu au démarrage), si la mémoire est celle de ce
    compte et que l'e-mail, le numéro, le prénom ou le nom n'est plus le même, elle est effacée
    (`forgetLastSignInIfChanged`, effet de `AuthProvider`) ;
  - une mémoire écrite avant `user_id` est reconnue par l'e-mail ou le numéro.
- **Motif** : ne pas proposer « Bon retour » avec des informations fausses ou d'un compte qui n'existe plus.
- **Portée** : app (`features/auth/utils/last-sign-in.ts`, `utils/after-success.ts`, `providers/AuthProvider.tsx`).
  La déconnexion simple et « Ce n'est pas vous ? » ne l'effacent toujours pas (décision 2026-11-28-app-memoire-gardee).
  L'indicatif mémorisé (`yamo.auth.last-phone-country`) n'est pas concerné.
- **Corollaires** : après un changement, la prochaine connexion réussie réécrit la mémoire à jour. Une mémoire
  ancienne sans `user_id`, dont l'e-mail et le numéro ont changé tous les deux, n'est plus reconnue et reste.
- **Tranché par** : l'humain (demande dans le chat)
