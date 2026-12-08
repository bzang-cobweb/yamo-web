# `2026-12-08` — Calendrier d'une offre : le titre composé sous le titre de la barre

Remplace (en partie) : 2026-12-02-calendrier-offre-titre.md (« ni titre composé »)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-08 : « détail calendrier mettre le titre composé en dessous du
  titre de la page » ; entre la barre (modification de l'app) et une ligne au-dessus de la grille (serveur seul), il a
  choisi la barre.
- **Ce qui est retenu** : le mois du calendrier d'une offre sert `subtitle`, la ligne du type (« Location meublée ·
  Studio · Douala », `OfferCardTitle::of()[1]`) ; l'app la montre sous le titre de la barre, petite et grise, alignée
  comme lui (à gauche). Rien sans ligne du type, ni dans « Calendrier » de toutes ses offres.
- **Motif** : la demande.
- **Portée** : web (`OfferCalendar::month`) ; app (`OfferCalendarScreen` passe `subtitle` à `BackHeader`, type
  `OfferCalendarMonth`) : une nouvelle version, accord donné.
- **Tranché par** : l'humain
