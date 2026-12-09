# `2026-12-09` — Pages « Partenaires » et détail d'un partenaire : titre à gauche

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-09 : « in partenaires page align title in the left », puis
  « partenaire détail aligné le titre à gauche ».
- **Ce qui est retenu** : la barre du haut de `PartnersScreen` et de `PartnerDetailScreen` passe
  `titleAlign="left"`, comme les autres listes.
- **Exception serveur-d'abord** : fixé côté app, demandé explicitement par l'humain ; l'alignement de cette barre
  n'est pas servi par l'API pour ces écrans dédiés.
- **Portée** : mobile (`src/features/partner/screens/`).
- **Tranché par** : l'humain
