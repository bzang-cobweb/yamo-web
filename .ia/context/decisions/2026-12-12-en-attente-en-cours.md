# `2026-12-12` — « x en attente » et « x en cours » sur la carte d'une offre et sous « Réservations »

Remplace (en partie) : 2026-12-12-message-non-lu.md — la deuxième ligne de « Réservations » de la page d'une offre.

- **Type** : décision
- **Question posée** : « sur les cards mes offres renommer x réservations en attente par x en attente et rajouter x en
  cours s'il y en a. utiliser ces 2 informations sur la page de détail d'une offre comme deuxième ligne du lien
  réservations » (humain, chat du 2026-12-12).
- **Décision** :
  - « En cours » : les réservations acceptées dont les dates couvrent aujourd'hui (arrivée, départ, séjour en cours,
    visite du jour) — `Booking::scopeOngoing`.
  - Carte de « Mes offres » : « 2 en attente » (orange, ouvre ses réservations en attente) et « 1 en cours » (vert, ouvre
    celles d'aujourd'hui, acceptées), chacune seulement s'il y en a.
  - Page de l'offre : « Réservations » a pour deuxième ligne « 2 en attente · 1 en cours », rien s'il n'y a ni l'un ni
    l'autre (plus le nombre de messages non lus des réservations).
- **Motif** : la demande.
- **Portée** : `OfferListing`, `OfferSpaceMenu`, `Booking::scopeOngoing`, lang `offer.list.pending_short` /
  `ongoing_short` (fr, en, de). Serveur seulement.
- **Tranché par** : humain.
