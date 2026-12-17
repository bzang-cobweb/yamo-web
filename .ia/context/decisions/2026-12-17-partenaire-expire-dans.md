# `2026-12-17` — Partenaire : « Expire dans … » sans « Affiché, »

- **Type** : décision
- **Question posée** : « réduire le texte "affiché, expire dans ..." par "expire dans ..." » (humain, chat du 2026-12-17).
- **Décision** : la pastille d'affichage d'un partenaire dans ses derniers jours dit « Expire dans 3 jours », « Expire
  demain », « Expire aujourd'hui » (en, de de même), sans « Affiché, » ; partout où elle paraît (sa carte, sa page, la
  ligne « Abonnement »). Les offres gardent « Affichée, expire dans … » (non demandé).
- **Mécanisme** : `partner::partner.member.status.expires_in`, `expires_tomorrow`, `expires_today` (fr, en, de).
- **Portée** : serveur seulement ; tests `MyPartnerApiTest`, `SubscriptionTest`.
- **Tranché par** : humain.
