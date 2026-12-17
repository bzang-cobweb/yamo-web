# `2026-12-17` — Partenaire : « Expire le … » au lieu de « Affiché jusqu'au … »

- **Type** : décision
- **Question posée** : « renommer texte "affiché jusqu'au ..." par "expire le ..." » (humain, chat du 2026-12-17).
- **Décision** : la pastille d'affichage d'un partenaire validé, hors de ses derniers jours, dit « Expire le 16 juin
  2027 » (en « Expires on … », de « Läuft am … ab ») ; avec « Expire dans … », « Expire demain », « Expire aujourd'hui »
  puis « Expiré le … », la suite se lit d'un trait. Vert tant qu'il est affiché. La phrase du formulaire « Ce partenaire
  est affiché sur l'application jusqu'au … » ne change pas ; les offres non plus.
- **Remplace** : « Affiché jusqu'au … » (décision 2026-12-05-sans-abonnement-gratuit, pour le texte).
- **Mécanisme** : `partner::partner.member.status.shown_until` (fr, en, de).
- **Portée** : serveur seulement ; test `MyPartnerApiTest`.
- **Tranché par** : humain.
