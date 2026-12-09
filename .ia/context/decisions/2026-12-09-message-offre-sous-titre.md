# `2026-12-09` — Page d'un échange sur une offre : son titre composé en sous-titre

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-09 : « pour offer_messages ajouter le titre composé comme
  sous-titre de la page de détail ».
- **Ce qui est retenu** : sur la page d'une conversation `offer_message`, sous le titre (le titre de l'offre), le titre
  composé de l'offre (« Location · Appartement · Douala »), la même ligne que le sous-titre de « Prolonger »
  (`Offer::subscriptionSubtitle`, `OfferCardTitle`), servie comme `type_label`, à la place de rien. Une offre
  introuvable : rien.
- **Décidé seul** : réutiliser `type_label`, déjà affiché par l'app sous le titre d'une page (« Demande · Séjour ») :
  aucune modification de l'app.
- **Portée** : web (module Offer). App : aucun changement.
- **Tranché par** : l'humain
