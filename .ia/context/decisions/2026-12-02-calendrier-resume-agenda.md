Remplacée par : 2026-12-02-calendrier-jour-selectionne.md

# `2026-12-02` — Calendrier de « Mes offres » : le résumé du mois et l'agenda

- **Type** : décision
- **Complète** : 2026-12-02-calendrier-mes-offres.md
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « qu'est ce que tu proposes comme informations dans le
  calendrier ? » ; quatre propositions (résumé, nombre par case, agenda, filtre Offre) ; réponse : « fais le 1 et le 3 ».
- **Ce qui est retenu** :
  - Au-dessus de la grille, `summary` (une ligne chacun) : « N demandes à traiter ce mois-ci » en orange (demandes du
    mois en attente d'une réponse, seulement s'il y en a) ; « Acceptés ce mois-ci : 5 séjours · 4 visites » (acceptées
    ou terminées, arrivée ou visite dans le mois ; « Aucune demande acceptée ce mois-ci » sinon) ; « 62 % des nuits
    réservées » (nuits acceptées des offres meublées publiées, sur leurs nuits du mois ; seulement s'il y en a).
  - Sous la légende, `agenda` « Ce mois-ci » : les demandes du mois (en attente ou acceptées, sans les expirées), par
    date, en cartes de « Demandes reçues » avec le titre de l'offre ; sans boutons, la carte ouvre la demande.
  - Servi par `GET /api/v1/my-offers/calendar` seulement ; le calendrier d'une offre n'en a pas (l'app ne montre
    rien quand ils sont absents).
- **Motif** : la demande.
- **Portée** : web (`OfferCalendar`, textes `offer::booking.calendar`, `OfferCalendarApiTest`) ; app
  (`OfferCalendarScreen`, types, test).
- **Tranché par** : l'humain (choix dans le chat) ; ce que compte chaque ligne, l'agenda sans boutons : décidé seul.
