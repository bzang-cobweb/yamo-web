# `2026-12-04` — Plus d'instructions de paiement par défaut : par pays seulement

- **Type** : décision
- **Remplace en partie** : 2026-12-04-instructions-par-pays.md (le repli sur les instructions par défaut)
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « application enlever l'instruction de paiement par
  défaut ».
- **Ce qui est retenu** : l'onglet « Abonnements » de la page Application n'a plus que la liste « Instructions par
  pays ». Une notification « à payer » prend celles du pays de l'offre ou du partenaire ; un pays sans ligne, ou une
  langue vide, n'en a pas (plus de repli). La colonne `settings.payment_instructions` reste en base, plus lue ni
  modifiable (pas de suppression de colonne).
- **Motif** : la demande.
- **Portée** : web : `Setting` (`paymentInstructions()`, plus `payment_instructions` dans les champs ni les
  traductions), `SettingResource`, traductions ; tests `SubscriptionTest`, `ApplicationTest`. Rien dans l'app.
- **Corollaires** : en production, vérifier que chaque pays actif a ses instructions avant de compter dessus.
- **Tranché par** : l'humain.
