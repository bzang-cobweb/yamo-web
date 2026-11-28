# `2026-11-28` — App : « Ce n'est pas vous ? » garde la mémoire de l'appareil

- **Type** : décision
- **Question posée** : demande de l'humain dans le chat, le 2026-11-28 : « il faut le sauvegarder même si on essaye
  avec un autre compte » (le « cookie » du panneau de connexion).
- **Ce qui est retenu** : « Ce n'est pas vous ? » montre le formulaire de connexion (avec le logo, comme sans mémoire)
  sans effacer la mémoire de l'appareil (`yamo.auth.last-sign-in`, stockage sécurisé). Refermé puis rouvert, le
  panneau propose de nouveau « Bon retour ». La mémoire n'est remplacée que par une connexion réussie
  (`saveLastSignIn`), avec ce compte ou un autre.
- **Motif** : essayer un autre compte ne doit pas faire perdre le compte habituel de l'appareil.
- **Portée** : app (`features/auth/components/AuthFlow.tsx`). `clearLastSignIn` n'est plus appelé nulle part : la
  mémoire n'a pas de durée, la déconnexion ne l'efface pas, la suppression du compte non plus.
- **Corollaires** : la mémoire disparaît seulement si le système l'efface (désinstallation sur Android ; sur iOS le
  trousseau peut survivre à une réinstallation). Une durée de vie ou un effacement à la suppression du compte restent à
  décider.
- **Tranché par** : l'humain (demande dans le chat)
