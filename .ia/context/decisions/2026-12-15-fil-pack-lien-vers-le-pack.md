# `2026-12-15` — Fil d'un pack : « Voir le pack » dans le menu ⋮

- **Type** : décision
- **Question posée** : « fil message pour pack mettre un lien vers le pack dans le menu » (humain, chat du 2026-12-15).
- **Décision** : dans le fil d'un pack (sa conversation avec l'équipe), le menu ⋮ commence par « Voir le pack », vers la
  page du pack (`/profile/menu/pack.{id}`), puis « Paiement » (et « Prolonger » s'il est proposé). Comme « Ma
  réservation » dans le fil d'une réservation.
- **Motif** : la demande.
- **Portée** : serveur seulement — `AddPackToSubscriptionConversation`, `SubscriptionPack::pageLink` (l'adresse de la
  page, que `PackSpaceMenu::link` reprend), clé `pack.view` en fr/en/de, `PackPurchaseTest`.
- **Tranché par** : humain.
