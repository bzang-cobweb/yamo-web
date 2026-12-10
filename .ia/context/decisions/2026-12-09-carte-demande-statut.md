Remplacée par : 2026-12-10-demande-carte-comme-fil.md

# `2026-12-09` — Carte d'une demande dans « Messages » : où elle en est

Remplace (en partie) : 2026-12-09-cartes-messages-expediteur.md (« Demande de séjour · le logement » pour toute demande)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-09 : « cards messages : offres -> demandes -> statut acceptée ->
  step : demande de séjour/visite acceptée ; refusée -> … refusée ; annulée -> … annulée ; terminée -> séjour/visite
  terminé.e », puis « statut expirée -> step : demande de séjour/visite expirée ».
- **Ce qui est retenu** : la ligne grise de la carte d'une demande dit son statut, puis le logement : « Demande de séjour
  acceptée · … », « Demande de visite refusée · … », « Demande de séjour annulée · … », « Demande de séjour expirée · … »,
  « Séjour terminé · … » / « Visite terminée · … ». En attente : « Demande de séjour · … », comme avant.
- **Décidé seul** : « terminée » compte aussi une demande acceptée dont le dernier jour est passé (comme la pastille
  « Terminée » de sa page, `Booking::isCompleted`) ; la carte des avis (« Avis · … ») ne change pas.
- **Portée** : web (module Offer, textes `offer::booking.card_completed` et `card_expired` fr/en/de). App : aucun changement.
- **Tranché par** : l'humain
