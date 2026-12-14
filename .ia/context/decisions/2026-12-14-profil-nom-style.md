# `2026-12-14` — Profil d'un membre : le nom au style des autres en-têtes

- **Type** : décision
- **Question posée** : « le style du titre n'est pas le bon », précisé : « le titre dans le profil, son nom » (humain,
  chat du 2026-12-14).
- **Décision** : dans le profil d'un membre (sa page et son panneau), le nom sous la photo a le même style que dans les
  autres en-têtes (panneau d'un membre d'un partenaire, invitation reçue) : 18 points, en gras ; plus le style
  « sous-titre », plus grand.
- **Mécanisme** : un seul style, `AVATAR_NAME_STYLE` (exporté par `FormAvatarHeader`), utilisé par les deux.
- **Portée** : app — `FormAvatarHeader`, `MemberScreen`. Aucun changement serveur.
- **Tranché par** : humain.
