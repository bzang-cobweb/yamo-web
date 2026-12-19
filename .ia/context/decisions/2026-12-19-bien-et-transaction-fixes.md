# `2026-12-19` — En éditant une annonce, le bien et la transaction ne changent plus

- **Remplace** (en partie) : `2026-12-06-vente-type-offre.md` — une location publiée pouvait encore changer de type,
  une annonce jamais publiée restait libre.
- **Type** : décision
- **Question posée** : « quand on édite une annonce, on ne peut plus changer le bien et la transaction » (humain, chat du
  2026-12-19).
- **Décision** : le « Bien » (`property_type`) et la « Transaction » (`rental_type`) se choisissent à la création (la
  première étape, avant que l'annonce existe) ; ensuite, publiée ou non, ils sont en lecture seule dans le formulaire,
  avec « Choisi à la création de l'annonce : il ne change plus. », et ce que l'app envoie pour eux est ignoré.
- **Mécanisme** : `Domain::fixedOnEdit()` (`RentalDomain` : `property_type`, `rental_type`) ; `OfferForm` les fige à
  leur valeur (`fixedValues()`, déjà appliqué par `OfferRequest` et `OfferController`).
- **Portée** : serveur seulement (le back-office reste libre) — `Domain`, `RentalDomain`, `OfferForm`, textes
  `offer.fixed_on_edit`, `OfferSpaceApiTest`.
- **Tranché par** : humain.
