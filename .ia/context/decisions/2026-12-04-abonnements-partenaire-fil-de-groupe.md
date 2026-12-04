Remplacée par : 2026-12-04-fil-abonnement-partenaire-a-part.md

# `2026-12-04` — Les notifications d'abonnement d'un partenaire dans son fil de groupe

- **Type** : décision
- **Remplace** : 2026-12-04-fil-des-abonnements.md (pour les partenaires ; les offres gardent `subscription:offer:x`)
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « est-ce que ce n'est pas mieux pour les partenaires de
  conserver le même fil de notification ? », puis « garder les notifications des partenaires dans le même fil thread
  partner:x ».
- **Ce qui est retenu** : les notifications d'abonnement d'un partenaire (à payer, validée, refusée) vont dans son fil de
  groupe (`Partner::groupThread()`, `partner:group:{id}`), avec ses autres notifications ; une offre garde
  `subscription:offer:{id}`. Règle générale : une cible qui est un groupe (`NotifiableGroup`) garde son fil.
- **Motif** : toute l'histoire du partenaire au même endroit, sous son filtre.
- **Portée** : web : `SubscriptionNotification::threadOf()` ; test `SubscriptionTest`. Rien dans l'app.
- **Corollaires** : tous les comptes rattachés au partenaire lisent son fil, donc le montant, la référence et les
  instructions de paiement, pas seulement ses administrateurs.
- **Tranché par** : l'humain.
