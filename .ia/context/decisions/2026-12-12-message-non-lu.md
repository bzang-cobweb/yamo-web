Remplacée (en partie) par : 2026-12-12-en-attente-en-cours.md

# `2026-12-12` — « x messages non lus » au lieu de « x notifications non lues »

- **Type** : décision
- **Question posée** : « remplacer x notification non lue par x message non lu » (humain, chat du 2026-12-12).
- **Décision** : le libellé `offer::booking.profile.unread_count` devient « 1 message non lu », « 3 messages non lus »
  (en : unread message(s) ; de : ungelesene Nachricht(en)). Partout où il s'affiche, le nombre compte désormais des
  **messages** non lus, plus des conversations :
  - carte de « Mes offres » : la somme des messages non lus des conversations de l'offre (réservations, questions,
    abonnement) ; le compteur ouvre « Messages » de la page de l'offre (`offer.space.messages`) ;
  - page d'une offre : « Réservations » (fils des réservations) et « Messages » (toutes ses conversations) ;
  - carte de « Mes réservations » : déjà les messages non lus de son fil.
- **Motif** : la demande ; un nombre qui dit ce qu'il compte.
- **Portée** : lang `booking.php` (fr, en, de), `OfferListing`, `Offer::unreadMessages` (avec un sujet),
  `OfferSpaceMenu` ; `Offer::unreadConversations`, devenue inutile, est retirée.
- **Tranché par** : humain.
