# `2026-12-14` — Carte mise en avant ; le pack gratuit en vert

- **Type** : décision
- **Question posée** : (demande) « appliquer un style différent sur la card gratuite pour la rendre plus visible ».
- **Réponse de l'humain** : la demande elle-même (vaut accord pour la capacité ajoutée à l'app).
- **Ce qui est retenu** : une capacité générique servie : `ListItem::emphasis($tone)` (`emphasis` dans l'item, absent
  sinon) ; l'app dessine la carte avec une bordure de 2 px et un fond léger (8 %) de la couleur du ton, celles des
  pastilles (`TONE_COLORS`). Sur « Tarifs », une formule gratuite est mise en avant en `success` (vert).
- **Motif** : l'essai gratuit se voit d'un coup d'œil ; réutilisable pour d'autres cartes sans nouvelle version de
  l'app.
- **Portée** : `packages/form` (`ListItem`), `SubscriptionPricingListing::item` ; app : `ListItemCard`, type `ListItem`.
- **Corollaires** : les cartes de « Prolonger » (options du formulaire) ne sont pas concernées.
- **Tranché par** : l'humain ; la forme (bordure et fond du ton), la session
