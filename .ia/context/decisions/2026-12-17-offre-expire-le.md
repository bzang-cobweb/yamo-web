# `2026-12-17` — Offre : « Expire le … », « À partir du … »

- **Type** : décision
- **Question posée** : « texte pastille offre "affichée jusqu'au xxxx" faire pareil. montres moi d'abord », puis « oui
  applique et affichée à partir du xxxx devient à partir du xxx » (humain, chat du 2026-12-17).
- **Décision** : la pastille d'affichage d'une offre prend les textes des partenaires et des packs : « Expire le … »
  (avant « Affichée jusqu'au … »), « Expire dans 3 jours », « Expire demain », « Expire aujourd'hui » (sans « Affichée, »),
  et « À partir du … » (avant « Affichée à partir du … ») ; en, de de même. « Expirée le … » et « Pas affichée » ne
  changent pas, ni les couleurs.
- **Mécanisme** : `offer::offer.list.published_until`, `expires_*`, `published_from` (fr, en, de).
- **Portée** : serveur seulement ; tests `OfferApiTest`, `OfferVisibilityApiTest`.
- **Tranché par** : humain.
