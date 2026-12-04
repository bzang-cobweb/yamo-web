Remplacée en partie par : 2026-12-04-sans-instructions-par-defaut.md (le repli sur les instructions par défaut)

# `2026-12-04` — Les instructions de paiement des abonnements, par pays

- **Type** : décision
- **Complète** : 2026-12-03-abonnements.md
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « backoffice dans application les abonnements, les
  instructions de pays sont différentes d'un pays à l'autre ».
- **Ce qui est retenu** : dans l'onglet « Abonnements » de la page Application, sous les instructions par défaut, une
  liste « Instructions par pays » (un pays actif, une seule fois, et son texte par langue). La notification « à payer »
  prend celles du pays de l'offre ou du partenaire ; un pays sans ligne, ou une langue vide, reprend celles par défaut.
- **Motif** : les moyens de paiement (Orange Money, MTN MoMo, Wave…) et les bénéficiaires changent d'un pays à l'autre.
- **Portée** : web : colonne `settings.country_payment_instructions` (json, nullable, migration additive),
  `Setting::paymentInstructions($locale, $countryId)`, `SettingResource`, `SubscriptionNotification` ; tests
  `ApplicationTest`, `SubscriptionTest`. Rien dans l'app.
- **Corollaires** : un pays désactivé garde sa ligne enregistrée, sans plus être proposé dans la liste.
- **Tranché par** : l'humain (demande dans le chat) ; la forme (liste dans les réglages, repli par défaut) par Claude.
