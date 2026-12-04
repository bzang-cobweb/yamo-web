Remplacée par : 2026-12-04-encadre-note-centree.md

# `2026-12-04` — L'encadré en tête d'une demande ou d'un abonnement : une ligne compacte, la pastille à droite

- **Type** : décision
- **Remplace** : 2026-12-04-recapitulatif-centre-sans-bordure.md, 2026-12-04-encadre-sur-fond.md ; en partie
  2026-12-04-encadre-colle-a-la-barre.md (son style ; collé, d'un bord à l'autre, reste)
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « je ne suis pas convaincu par le style de l'encadré. tu as
  des propositions ? » ; quatre propositions (A bandeau gris, B sans fond avec un trait, C ligne compacte pastille à
  droite, D bandeau à la couleur du statut), C recommandée ; réponse : « mettre C » ; puis « statut aligné verticalement à la hauteur de l'encadré » et « inverser le statut et
  l'autre bloc ».
- **Ce qui est retenu** : un encadré servi peut être `layout: inline` : la pastille à gauche, centrée en hauteur ; le titre en
  gras et le texte en gris à droite, alignés à droite ; un trait fin dessous, sans fond ni arrondi ; `attached`, collé à la barre du haut, d'un bord à
  l'autre de l'écran. Le récapitulatif d'une demande (« Séjour du … au … », voyageurs et prix) et l'encadré d'un
  abonnement (« 3 mois · 13 500 FCFA », « Référence … ») sont servis ainsi. Comme les cartes de « Mes offres » et des
  notifications ; la conversation commence plus haut. Les capacités `centered`, `bordered`, `filled` restent dans l'app,
  plus servies pour ces deux encadrés.
- **Motif** : le choix de l'humain.
- **Portée** : web : `BookingThreadDetailsService`, `AddSubscriptionToNotificationThread` ; tests `BookingThreadTest`,
  `SubscriptionTest`. App : `NotificationBox.layout`, `DetailBoxes` ; test `DetailBoxes.test`. Une app pas encore
  redéployée affiche l'encadré bordé d'avant.
- **Tranché par** : l'humain.
