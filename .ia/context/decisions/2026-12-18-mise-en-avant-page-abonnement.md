# `2026-12-18` — Mise en avant : sa page « Abonnement », comme celle d'un partenaire

- **Type** : décision
- **Question posée** : « la page abonnement ne s'ouvre pas elle affiche plutôt le paiement ».
- **Ce qui est retenu** : sur la page d'une annonce, la ligne « À la une » / « En vedette dans la région » ouvre toujours
  sa page (`offer.{id}.offer_featured`, `offer.{id}.offer_boosted`), comme la page « Abonnement » d'un partenaire
  (décision 2026-12-17-page-abonnement-partenaire) : en titre « À la une », le titre de l'annonce dessous ; ses
  pastilles (« Expire le … », « Paiement en attente », « Refusé ») ; « Période » (validé) ; « Paiement », sa formule
  (« 1 mois · 10 000 FCFA »), qui ouvre son panneau ; le motif d'un refus ; « Messages », son fil ; en bas « Prolonger
  l'abonnement » quand c'est possible. Sans abonnement encore : « Aucun abonnement pour l'instant », à quoi il sert, et
  « Mettre à la une » en bas, qui ouvre ses formules en panneau.
- **Portée** : web (`OfferSpaceMenu::promotionPage`, traductions). App : aucun changement.
- **Tranché par** : humain (la demande) ; session (le contenu, calqué sur le partenaire)
