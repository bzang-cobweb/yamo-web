# `2026-12-04` — Les abonnements en cartes, un bouton radio par carte

- **Type** : décision
- **Complète** : 2026-12-04-formules-abonnement.md
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « présenter les abonnements sous forme de card avec un
  bouton comme radio ».
- **Ce qui est retenu** :
  - Un champ radio peut se présenter en cartes (`Field::radio()->cards()`, clé servie `display: cards`) : une carte par
    option, son libellé en gras, son complément (`hint`) dessous, le rond à droite ; la carte choisie, bordure et rond
    de la couleur principale (bordure de même épaisseur : rien ne bouge). Un seul choix.
  - L'écran « Prolonger » s'en sert : « 3 mois » en gras, « 13 500 FCFA » (ou « Gratuit ») dessous.
  - Le compteur d'un abonnement en attente devient « Paiement en attente », sans la référence (il tenait sur deux lignes
    sur la carte d'un partenaire ; la référence est dans la notification qu'il ouvre).
- **Motif** : la demande.
- **Portée** : web : `Field::cards()` (packages/form), `SubscriptionExtendForm`, `ExtendAction`, traductions ; test
  `SubscriptionTest`. Mobile : type `display`, `RadioField` ; test `OptionalChoice`. Fixé côté app avec l'accord de
  l'humain (la demande) ; redéploiement nécessaire (sans lui, les boutons simples avec « 3 mois » seul : le prix
  manque, voir corollaire).
- **Corollaires** : une app pas encore redéployée affiche le libellé sans le complément : la durée sans le prix. À
  redéployer avant de lancer des abonnements payants.
- **Tranché par** : l'humain (demande dans le chat).
