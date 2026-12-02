# `2026-12-02` — « Mes réservations » : une carte qui suit une réservation

- **Type** : décision
- **Remplace en partie** : 2026-11-21-reservations-note.md, 2026-11-21-reservations-prix-comme-accueil.md,
  2026-11-21-reservations-sans-nombre-personnes.md, 2026-11-22-reservations-coeur.md (le cœur),
  2026-11-27-reservations-oeil-voir.md
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « mes réservations adapter les cards en mettant les avis
  dans un tag », puis « quelles sont les informations à mettre/retirer dans les cards réservations sachant qu'il
  s'agit d'une réservation » ; proposition : dates en avant, total, durée et voyageurs ; sans prix unitaire, détails,
  cœur ni note ; réponse : « Oui, fais-le », puis « enlever l'oeil ».
- **Ce qui est retenu** (`BookingItem`, `BookingListing`) :
  - En titre le titre composé, dessous le titre saisi (inchangés) ; en gras les dates (« Du 1 déc. 2026 au 5 déc.
    2026 », « Le 2 déc. 2026 ») ; dessous le type, les nuits d'un séjour, les voyageurs et le total figé
    (« Séjour · 4 nuits · 2 voyageurs · 180 000 FCFA ») ; le statut sur la photo ; les messages non lus en bas.
  - Retirés : le prix à l'unité et les détails du logement, la note des avis (et son panneau), le cœur des favoris,
    l'œil vers la fiche. La carte ouvre la page de la demande.
  - Textes `offer::booking.list.nights` et `guests_count` (fr/en/de).
- **Motif** : la carte sert à suivre une réservation, pas à choisir une offre.
- **Portée** : web (`BookingItem`, `BookingListing`, textes, `BookingApiTest`). Rien dans l'app.
- **Tranché par** : l'humain (accord dans le chat) ; l'ordre de la ligne et les dates en gras : décidé seul.
