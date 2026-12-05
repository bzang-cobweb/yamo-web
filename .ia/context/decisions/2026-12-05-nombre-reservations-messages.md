# `2026-12-05` — « 3 réservations », « 2 messages » au-dessus des cartes depuis la page de l'offre

Remplace : 2026-11-22-notifications-nombre.md (en partie : le libellé, toujours « notifications »)

- **Type** : décision
- **Question posée** : « x réservations, x messages » ; précisé : le nombre au-dessus des cartes (« List count »).
- **Ce qui est retenu** : ouvertes depuis « Réservations » ou « Messages » de la page de l'offre (offre et type fixés), les notifications disent leur nombre en « 3 réservations » / « 2 messages » (« Aucune réservation », « Aucun message ») ; ailleurs, « 3 notifications ». Un module le rédige par `NotificationFilter::pageCount()` ; `NotificationFilters::pageCount()` revient à « notifications ».
- **Motif** : demande de l'humain ; texte servi, aucune version de l'app.
- **Portée** : contrat `NotificationFilter` (Partner, Subscription : `null`), `OfferNotificationFilter`, `NotificationFilters`, `NotificationPageResource::withTotal`, `NotificationController` ; textes `offer::offer.space.bookings_count|messages_count` (fr, en, de). La deuxième ligne des liens de la page reste « x notifications non lues ».
- **Corollaires** : `NotificationFiltersTest::test_a_link_of_the_offer_page_fixes_the_type_too`.
- **Tranché par** : humain, 2026-12-05
