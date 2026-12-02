# `2026-12-02` — Calendrier de toutes mes offres : sans titre ; « Demande acceptée » dans la légende

- **Type** : décision
- **Remplace** : 2026-12-02-calendrier-titre-nombre.md
- **Remplace en partie** : 2026-12-02-calendrier-quatre-points.md (« Réservation acceptée »)
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « enlever le titre x offres », puis « pourquoi mélanger
  demande et réservation ? ».
- **Ce qui est retenu** :
  - Plus de titre au-dessus de la grille du calendrier de toutes ses offres (`heading` à `null`, la clé
    `offer::booking.calendar.offers_count` retirée) ; l'app n'affiche le bloc du titre que s'il a quelque chose
    (`heading` devient facultatif).
  - La légende ne parle que de demandes : « Demandes en conflit », « Demande à traiter », « Demande acceptée »,
    « Bloqué » (en : « Request accepted », de : « Anfrage angenommen »). Une visite acceptée n'est pas une
    réservation.
- **Motif** : la demande ; un seul mot pour une seule chose.
- **Portée** : web (`OfferCalendar`, textes `offer::booking.calendar`, `OfferCalendarApiTest`) ; app
  (`OfferCalendarScreen`, types, test).
- **Tranché par** : l'humain (demandes dans le chat) ; « Demande acceptée » : décidé seul.
