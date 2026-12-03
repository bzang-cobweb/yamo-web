# `2026-12-03` — Cartes de « Mes partenaires » : les clics, une main et le nombre

- **Type** : décision
- **Complète** : 2026-12-03-mes-partenaires-vues-expiration.md (les clics, mis en attente)
- **Question posée** : l'humain, dans le chat, le 2026-12-03 : « ajouter le tag nombre de vues et de clics sur les
  cards comme sur mes offres » ; constat : l'app ne connaît que l'œil et le cœur ; proposition : une pastille « main +
  nombre » servie par le serveur ; réponse : « Oui, ajoute-la ».
- **Ce qui est retenu** :
  - Serveur : `ListItem::clicks(count, label, besideRating)`, servi `clicks` (comme `views` et `saves`) ;
    `MyPartnerListing` le sert après les vues (« 3 clics » pour les lecteurs d'écran).
  - App : `ViewsCount` accepte l'icône `tap` (iOS `hand.tap`, Android `touch_app`) ; `ListItemCard` montre `clicks` en
    pastille après les vues et les favoris. Capacité générique, pour toute liste.
- **Motif** : la demande.
- **Portée** : web (`packages/form` `ListItem`, `MyPartnerListing`, `MyPartnerApiTest`) ; app (`ViewsCount`,
  `ListItemCard`, `types`, `ProfileListScreen.test.tsx`). Redéploiement de l'app : une app plus ancienne n'affiche pas
  les clics.
- **Tranché par** : l'humain (accord dans le chat) ; l'icône : décidée seule.
