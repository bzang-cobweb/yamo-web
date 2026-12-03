Remplacée par : 2026-12-03-logo-vide-icone.md

Remplace : 2026-12-03-initiales-sans-fond.md

# `2026-12-03` — Initiales d'un partenaire sans logo : en gris, dans un cadre

- **Type** : décision
- **Complète** : 2026-12-03-partenaire-sans-logo-initiales.md (plus de couleur)
- **Question posée** : l'humain, dans le chat, le 2026-12-03 : « logo vide mettre un cadre et texte gris ».
- **Ce qui est retenu** : à la place du logo, les initiales en gris (`textSecondary`), sans fond, dans un cadre fin à la
  couleur des bordures de carte. Le serveur ne sert plus que le texte (`image_initials: "TS"`) ; les couleurs
  (`Partner::INITIALS_COLORS`) sont retirées.
- **Motif** : la demande ; discret, comme un emplacement de logo.
- **Portée** : web (`packages/form` `ListItem`, `Partner`, `MyPartnerListing`, `MyPartnerApiTest`) ; app
  (`ListItemCard`, `types`, `ProfileListScreen.test.tsx`). Redéploiement de l'app.
- **Tranché par** : l'humain (demande dans le chat).
