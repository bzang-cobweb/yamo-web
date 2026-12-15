# `2026-12-15` — Valider un abonnement : un message facultatif au propriétaire

- **Type** : décision
- **Question posée** : « en backoffice, un abonnement validé avec un message. le message de l'admin ne s'affiche pas »
  (humain, chat du 2026-12-15).
- **Constat** : la validation n'avait pas de champ message ; le texte (« Merci pour votre confiance. ») avait été saisi
  dans « Référence de la transaction », un champ interne qui n'apparaît pas dans le fil.
- **Décision** : la validation d'un abonnement au back-office a un champ « Message au propriétaire », facultatif. Rempli,
  il est envoyé dans le fil de l'abonnement juste après « Abonnement validé », comme une réponse de l'équipe (le même
  envoi que « Messages »). Son aide dit que la référence de la transaction reste interne.
- **Motif** : la demande ; éviter qu'un mot au propriétaire finisse dans la référence du paiement.
- **Portée** : serveur seulement — `UserSubscriptionTable` (action « Valider »), traductions fr/en/de,
  `UserSubscriptionResourceTest`. L'abonnement déjà validé (`STAY-CMPKSB-EY7GAT`) garde son texte dans la référence ; il
  n'a pas été modifié.
- **Tranché par** : humain (demande), défaut appliqué pour la forme du champ.
