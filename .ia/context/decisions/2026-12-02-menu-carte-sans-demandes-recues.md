Remplacée en partie par : 2026-12-05-page-offre.md
# `2026-12-02` — Cartes de « Mes offres » : plus de « Demandes reçues » dans le menu ⋮

- **Type** : décision
- **Complète** : 2026-11-22-menu-demandes-recues.md (l'entrée disparaît)
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « est-ce que le menu dans les cards est nécessaire ? » ;
  proposition : garder le menu, retirer « Demandes reçues », n'afficher « Calendrier » que pour les meublées ;
  réponse : « oui, fais-le ».
- **Ce qui est retenu** :
  - Le menu ⋮ reste : Modifier, Calendrier, Publier ou Dépublier.
  - « Demandes reçues » est retiré : les compteurs du bas de la carte (demandes en attente, notifications non lues) et
    la cloche de la barre de « Mes offres » y mènent déjà. La clé `offer::booking.profile.notifications`, devenue
    inutile, est retirée (fr/en/de).
  - « Calendrier » reste pour toutes les offres, pour l'instant : le calendrier d'une offre non meublée sert aussi
    (visites colorées, décision 2026-11-20-calendrier-visites ; jours bloqués refusés aux demandes de visite). Le
    retirer pour les non meublées est soumis à l'humain.
- **Motif** : la demande ; doublon des compteurs.
- **Portée** : web (`OfferListing`, textes `offer::booking`, `OfferCalendarApiTest`). Rien dans l'app.
- **Tranché par** : l'humain (accord dans le chat) ; le maintien du calendrier en attendant : décidé seul.
