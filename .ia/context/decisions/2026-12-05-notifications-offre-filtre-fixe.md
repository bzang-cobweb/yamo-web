Remplacée en partie par : 2026-12-05-notifications-offre-trois-liens.md

# `2026-12-05` — « Notifications » de la page de l'offre : l'offre en filtre caché, fixe

Remplace : 2026-12-05-page-offre-notifications.md (en partie : le filtre envoyé par le lien)

- **Type** : décision
- **Question posée** : « detail offre notifications reset filters ».
- **Constat** : le lien envoyait `{offer}` ; or le champ « Logement » n'est visible qu'avec Type = Réservation. L'écran des filtres montrait tout à « Tous » avec un badge à 1, et « Effacer » ou « Appliquer » retirait l'offre : la liste repartait sur toutes les notifications.
- **Ce qui est retenu** : le lien envoie `{for_offer: id}`, un filtre caché (`Field::hidden`, `OfferNotificationFilter::FOR_OFFER`), comme le « Logement » caché de « Demandes » (2026-11-21-demandes-filtre-logement-cache) : il filtre sans s'afficher, ne compte pas dans le badge, reste après « Effacer » et « Appliquer ». Avec lui, ni « Logement » ni « Type de location » ne sont servis, et les types sont ceux de « Mes offres » (réservation, message, abonnement).
- **Motif** : les filtres de la page doivent rester sur l'offre ; tout est servi, aucune version de l'app.
- **Portée** : `OfferNotificationFilter`, `OfferSpaceMenu` ; les compteurs des cartes (qui envoient `type` + `offer`) ne changent pas.
- **Corollaires** : `NotificationFiltersTest::test_the_offer_page_fixes_its_offer_in_a_hidden_filter`.
- **Tranché par** : session, sur la demande de l'humain, 2026-12-05
