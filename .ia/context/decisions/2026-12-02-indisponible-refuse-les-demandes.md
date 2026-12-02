# `2026-12-02` — Rendre un jour indisponible refuse ses demandes en attente

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « que se passe t'il si on rend indisponible une date qui a
  des demandes en attente ? » ; constat : elles restaient « En attente » sans pouvoir être acceptées, le membre non
  prévenu jusqu'à l'expiration ; propositions : refus automatique ou blocage interdit ; « quelle est la meilleure
  solution ? » ; recommandation : le refus automatique ; réponse : « Oui, fais-le ».
- **Ce qui est retenu** :
  - Rendre un jour indisponible refuse les demandes qui attendent une réponse et l'occupent (un séjour une de ses
    nuits, une visite son jour), avec le message « Ces dates ne sont plus disponibles. » ; leurs membres reçoivent la
    notification de refus, comme quand une autre demande est acceptée sur ces dates (`BookingService::block`,
    `OfferAvailability::pendingOn`).
  - La confirmation les nomme : « Rendre indisponible le mercredi 9 décembre ? Les demandes en attente de Paul Etoa et
    Samuel Fotso seront refusées, et leurs auteurs prévenus. » ; sans demande en attente : « … ? Plus personne ne
    pourra le demander. » (fr/en/de).
- **Motif** : ces demandes ne pouvaient plus aboutir ; le membre est prévenu tout de suite, l'agent n'a pas à les
  refuser une à une.
- **Risque assumé** : un refus ne se défait pas ; la confirmation, en rouge, nomme les membres concernés.
- **Portée** : web (`BookingService`, `OfferAvailability`, `OfferCalendar`, textes `offer::booking.calendar`,
  `OfferCalendarApiTest`). Rien dans l'app.
- **Tranché par** : l'humain (accord dans le chat)
