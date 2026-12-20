# `2026-12-20` — Liens de mise en avant : leurs pastilles en deuxième ligne

- **Type** : décision
- **Question posée** : « 2ème ligne lien en vedette si date expire le xxxx ..., faire pareil pour à la une et en vedette
  dans la région ... » (humain, chat du 2026-12-20).
- **Décision** : les liens « En vedette » (page d'un partenaire), « À la une » et « En vedette dans la région » (page
  d'une annonce) ont en deuxième ligne, une fois un abonnement pris, les pastilles de son pack, comme le lien
  « Abonnement » : « Expire le 14 janv. 2027 », « Expire dans 3 jours », « Expire demain », « Expiré le … », « Paiement
  en attente », « Refusé ». Sans abonnement : « Mettre en vedette », « Mettre à la une »… (inchangé). Les textes
  « … jusqu'au :date » ne sont plus utilisés là.
- **Portée** : serveur seulement — `PartnerSpaceMenu::featuredEntry`, `OfferSpaceMenu::promotionEntry`
  (`SubscriptionPack::stateTags`) ; tests `PartnerSpaceApiTest`, `OfferPromotionPackTest`.
- **Tranché par** : humain.
