# `2026-12-06` — « Info » de toute notification d'une offre : la ligne « Offre » vers sa fiche

Complète : 2026-12-06-info-message-lien-offre.md

- **Type** : décision
- **Question posée** : « dans détail d'une notification qui concerne une offre, toujours mettre le lien vers l'offre dans une ligne de info ».
- **Ce qui est retenu** : en tête des lignes de « Info », « Offre » — le titre de l'offre, en lien vers sa fiche (`/offers/{id}`), pour toute notification qui concerne une offre : le fil d'une demande (`booking:…`, ses étapes, messages, rappels, invitation à donner son avis), une discussion avec l'éditeur (`offer_message:…`), le fil des abonnements d'une offre (`subscription:offer:…`). La ligne suit le droit d'ouvrir la fiche (règle `show`) : présente hors de la période d'affichage (la fiche s'ouvre, décision 2026-12-03-offre-hors-periode-fiche), absente pour une offre supprimée ou que le lecteur ne peut pas ouvrir.
- **Mécanique** : `Modules\Offer\Support\OfferInfoLine` (`of`, `prepend`) ; `BookingThreadDetailsService`, `AddOfferToMessageThread`, `AddOfferToSubscriptionThread` ; `AddSubscriptionToNotificationThread` ajoute ses lignes après celles déjà posées (plus d'écrasement), quel que soit l'ordre des écouteurs. Libellé `offer::offer.info_line` (remplace `offer::message.info_offer`).
- **Motif** : demande de l'humain ; une seule règle au lieu d'une par type de notification.
- **Portée** : servi ; les lignes à lien existent dans l'app (`SummaryLines`) : aucune version de l'app.
- **Corollaires** : `BookingThreadTest`, `OfferMessageApiTest`, `SubscriptionTest` (première ligne « Offre »).
- **Tranché par** : humain, 2026-12-06
