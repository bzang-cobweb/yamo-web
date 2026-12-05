Remplacée en partie par : 2026-12-05-page-offre-abonnement-fil.md (« Abonnement »)

# `2026-12-05` — Page de l'offre : « Réservations » en liste, « Abonnement » ajoute ou liste

Remplace : 2026-12-05-page-offre-abonnement-comme-partenaire.md ; 2026-12-04-abonnement-ouvre-le-fil.md (en partie : la page d'une offre) ; 2026-12-05-notifications-offre-trois-liens.md (en partie : « Réservations ») ; 2026-11-21-demandes-titre-logement-barre.md (en partie : le titre avec un logement)

- **Type** : décision
- **Question posée** : « abonnement ne fonctionne pas comme abonnement partenaire. ajouter abonnement si premier abonnement autrement liste notifications abonnement. réservations plutôt liste des réservations qui ouvre la dernière notification réservation ».
- **Ce qui est retenu** :
  - « Réservations » ouvre la liste des réservations reçues de l'offre (`offer.bookings.received`, filtre caché `offer`), chacune ouverte sur sa dernière notification ; titrée « Réservations », son nombre « 3 réservations » ; ses non lues en deuxième ligne du lien. Sans logement, la liste reste « Demandes », « 3 demandes reçues ».
  - « Abonnement » (offre publiée) : sans abonnement encore et une formule proposée, le formulaire « Prolonger » pour ajouter le premier ; sinon les notifications d'abonnement de l'offre (`/notifications/filtered`, `for_offer` + `type: subscription`, titrées « Abonnement »). La page d'un partenaire garde `ExtendAction::pageTarget`.
  - « Messages » ne change pas.
- **Motif** : demande de l'humain ; tout servi, aucune version de l'app.
- **Portée** : `OfferSpaceMenu`, `ReceivedBookingListing::titleFor|headingFor`.
- **Corollaires** : `OfferSpaceApiTest`, `BookingApiTest::test_accepting_from_the_card_and_the_counter_of_each_home`, `SubscriptionTest::test_the_subscription_page_of_an_offer_opens_at_any_time_from_its_card` ; dépend de 2026-12-05-premier-abonnement-a-tout-moment.
- **Tranché par** : humain, 2026-12-05
