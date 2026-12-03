Remplace : 2026-12-03-partenaire-sans-logo-initiales.md, 2026-12-03-initiales-cadre-gris.md

# `2026-12-03` — Carte sans logo : un cadre gris et une icône d'image vide

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-03 : « au lieu des initiales sur le logo vide, n'est-ce pas
  mieux une icone qui montre que c'est vide ? » ; avis : oui (« Mes partenaires » est la liste des propriétaires : il
  faut voir qu'un logo manque ; des initiales passent pour un logo) ; réponse : « Oui, fais-le ».
- **Ce qui est retenu** : sur une carte à image latérale sans image, l'app montre à la place un cadre fin gris et une
  icône d'image (iOS `photo`, Android `image`) en gris ; décoratif, caché aux lecteurs d'écran. Rien de servi : les
  initiales (`ListItem::imageInitials`, `image_initials`, `Partner::initials()`) sont retirées du serveur et de l'app.
- **Motif** : montrer qu'il manque un logo.
- **Portée** : web (`packages/form` `ListItem`, `Partner`, `MyPartnerListing`, `MyPartnerApiTest`) ; app
  (`ListItemCard`, `types`, `ProfileListScreen.test.tsx`). Redéploiement de l'app.
- **Tranché par** : l'humain (accord dans le chat) ; l'icône : décidée seule.
