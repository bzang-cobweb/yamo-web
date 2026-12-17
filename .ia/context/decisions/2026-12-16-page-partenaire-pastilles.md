# `2026-12-16` — Page d'un partenaire : les pastilles reviennent dans l'en-tête

- **Type** : décision
- **Question posée** : « page partenaire il manque les pastilles validé/refusé et affiché jusqu'au/pas affiché/en
  attente de paiement/... » (humain, chat du 2026-12-16).
- **Décision** : sous le nom et le slogan du partenaire, ses pastilles : sa validation (« Validé », « Refusé », « En
  validation »…) ; validé, son affichage (« Affiché jusqu'au … », le compte à rebours, « Expiré le … », « Pas
  affiché ») ; et « Paiement en attente » quand un abonnement attend son paiement. Pour tous ses comptes.
- **Remplace** : 2026-12-05-page-partenaire-sans-pastilles.
- **Mécanisme** : `PartnerSpaceMenu`, `header.tags` (`statusTag()`, `displayTag()`, `pendingSubscription()`), capacité
  d'app déjà là.
- **Portée** : serveur seulement ; tests `PartnerSpaceApiTest`, `SubscriptionTest`.
- **Tranché par** : humain.
