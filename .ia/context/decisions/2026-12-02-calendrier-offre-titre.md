# `2026-12-02` — Calendrier d'une offre : son titre dans la barre du haut, à gauche ; plus d'en-tête

- **Type** : décision
- **Remplace** : 2026-11-22-calendrier-titre-compose.md, et en partie 2026-11-19-contrat-calendrier-offre.md (le titre
  « Calendrier », l'adresse et les indications sous le titre)
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « détail calendrier d'une offre, mettre le nom de l'offre
  dans le titre aligné à gauche », puis « enlever le titre composé et l'adresse ».
- **Ce qui est retenu** :
  - La barre du haut du calendrier d'une offre porte le titre saisi de l'offre, aligné à gauche (`title`,
    `title_align: left`, lu par l'app pour `BackHeader`).
  - Plus rien entre la barre et la grille : `heading`, `composed_title`, `address` et `indication` servis à `null`.
    Les indications de l'adresse partent avec l'adresse (décidé seul).
- **Motif** : la demande.
- **Portée** : web (`OfferCalendar`, `OfferCalendarApiTest`) ; app (`OfferCalendarScreen`, types, test).
- **Tranché par** : l'humain (demandes dans le chat) ; les indications retirées avec l'adresse : décidé seul.
