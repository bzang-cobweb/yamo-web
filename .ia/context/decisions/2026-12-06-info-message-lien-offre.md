Remplacée (en partie) par : 2026-12-09-message-lien-offre.md

# `2026-12-06` — « Info » d'une discussion : une ligne vers l'offre

Complète : 2026-12-04-info-lignes-message.md

- **Type** : décision
- **Question posée** : « dans notification type message dans info ajouter une ligne avec un lien qui dirige vers l'offre ».
- **Ce qui est retenu** : dans « Info » de la page d'une notification de discussion (`offer_message:…`), en tête des lignes : « Offre » — le titre de l'offre, en lien vers sa fiche (`/offers/{id}`), puis prix, adresse, disponibilité comme avant. Pas de ligne quand l'offre est supprimée ou que le lecteur ne peut plus l'ouvrir (ni propriétaire, ni offre visible des autres).
- **Motif** : demande de l'humain.
- **Portée** : `AddOfferToMessageThread` ; lang `offer::message.info_offer` (fr, en, de). Les lignes à lien existent déjà dans l'app (`SummaryLines`) : servi, aucune version de l'app.
- **Corollaires** : `OfferMessageApiTest` (première ligne de « Info »).
- **Tranché par** : humain, 2026-12-06
