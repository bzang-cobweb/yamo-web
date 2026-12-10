Remplacée (en partie) par : 2026-12-10-avis-cartes-sans-titre-compose.md

# `2026-12-10` — Le titre composé de l'offre partout dans « Avis »

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-10 : « ajouté le titre composé de l'offre partout dans avis »,
  après « quand on regarde l'avis de l'autre membre sur votre avis, on perd l'information de l'offre ».
- **Décision** : partout où « Avis » nomme l'offre, son titre saisi en titre (« Studio meublé à Bonanjo »), le titre
  composé dessous en gris (« Location meublée · Studio · Douala », `OfferCardTitle::of`) — l'humain : « le titre de
  l'offre comme titre », « pas le titre composé » :
  - cartes « Vos avis » : le titre saisi en titre, le titre composé en gris (`ListItem::line`), puis le séjour ;
  - cartes « Avis sur vous » : l'auteur, le titre saisi en gras, le titre composé en gris ;
  - formulaires « Donner / Modifier votre avis » et lecture de son avis : le titre saisi en titre, le titre composé et
    le séjour en sous-titre ;
  - lecture de l'avis de l'autre : sous l'auteur, le titre saisi, le titre composé et le séjour, d'un seul tenant.
  Les cartes « Avis à donner » du voyageur aussi, mais seulement dans « Avis » : « Mes réservations » garde le titre
  composé en premier (`BookingItem::make(offerTitleFirst: true)`, l'humain : « le titre de l'offre en premier
  uniquement sur les avis »).
  Pas d'adresse : comme les autres plateformes, la ville est dans le titre composé, l'adresse reste sur la page de la
  réservation.
- **Motif** : la demande ; le nom que l'annonceur a donné à son offre d'abord, son type et sa ville en appui.
- **Portée** : paquet de formulaires (`ListItem::line`, servi seulement s'il est donné), serveur (`ReviewPanel`,
  `MyReviewsListing`, `ReviewShowForm`) ; dans l'app, la ligne grise des cartes d'avis (`ListItemCard`), demandée par
  l'humain.
- **Tranché par** : l'humain.
