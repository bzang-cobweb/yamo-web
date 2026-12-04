# `2026-12-04` — La notification d'un abonnement : l'abonnement en tête, un titre par étape

- **Type** : décision
- **Complète** : 2026-12-03-abonnements.md
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « la notification d'un abonnement doit afficher
  l'abonnement (durée et prix) et le titre doit dire si c'est une demande, un refus ou une validation ».
- **Ce qui est retenu** : titres « Demande d'abonnement », « Abonnement validé », « Abonnement refusé » (au lieu de
  « Prolongation à payer / validée / refusée ») ; le texte commence par « Abonnement : 6 mois · 25 000 FCFA » (« Gratuit »
  à 0), puis le texte de l'étape (et, à payer, les instructions de paiement). Le même dans l'app, l'e-mail et le SMS.
- **Motif** : la demande.
- **Portée** : web : `SubscriptionNotification`, traductions ; test `SubscriptionTest`. Les notifications déjà envoyées
  gardent leurs textes. Rien dans l'app.
- **Tranché par** : l'humain (demande dans le chat).
