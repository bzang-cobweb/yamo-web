# `2026-12-02` — Calendriers : le jour choisi sous la grille, plus de panneau

- **Type** : décision
- **Remplace** : 2026-12-02-calendrier-resume-agenda.md
- **Remplace en partie** : 2026-11-26-calendrier-en-panneau.md, 2026-11-26-calendrier-barre-du-bas.md
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « pas convaincu par cet affichage, proposer plutôt un
  affichage qui sélectionne un jour sur le calendrier » ; proposition : la grille en haut, le jour choisi dessous,
  sans panneau, résumé et agenda retirés ; question : les deux calendriers ? Réponse : « Oui, les deux ».
- **Ce qui est retenu** :
  - Le calendrier d'une offre et celui de toutes ses offres (onglet de « Mes offres ») : la grille, la légende en
    ligne, puis le jour choisi : son titre, ses demandes en cartes (Accepter, Refuser), « Aucune demande ce jour-là. »,
    puis la note ou « Bloquer ce jour » / « Débloquer » (calendrier d'une offre seulement).
  - Le jour choisi est encadré, sa couleur gardée (`MonthGridCell.focused`). À l'ouverture et à chaque changement de
    mois : aujourd'hui s'il est dans le mois, sinon le 1er. Toucher un jour le remplace sur place.
  - Le résumé et l'agenda du mois sont retirés (serveur, textes, app).
  - Les messages d'une réponse passent par le bandeau de la racine de l'app, plus par celui du panneau.
- **Motif** : la demande.
- **Portée** : web (`OfferCalendar`, textes `offer::booking.calendar`, `OfferCalendarApiTest`) ; app
  (`OfferCalendarScreen`, `MonthGrid`, types, test).
- **Tranché par** : l'humain (choix dans le chat) ; le jour par défaut, le cadre, la légende en ligne : décidé seul.
