# `2026-12-07` — « Visibilité » : un interrupteur « Afficher ma description »

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-07 : « visibilité ajouter afficher ma description ».
- **Ce qui est retenu** :
  - **L'interrupteur.** Le formulaire `auth.profile.privacy.visibility` sert « Afficher ma description » (clé
    `show_description` de `PrivacySettings`) après « Afficher ma photo de profil ». Son aide : « Sur votre profil, aux
    membres qui peuvent le voir. »
  - **Les textes** existent en fr, en et de.
  - **L'effet.** Coupé, la page publique d'un membre sert `description: null` (`MemberProfile`), et l'app ne
    l'affiche pas.
- **Motif** : la demande.
- **Décidé seul** :
  - Oui par défaut, comme la photo : la description est écrite pour être lue.
  - Le membre la voit toujours dans « Mes informations », et elle reste dans l'export de ses données.
- **Portée** : web (`PrivacySettings`, `ProfileVisibilityForm`, `MemberProfile`, textes). Rien dans l'app.
- **Tranché par** : l'humain (demande dans le chat)
