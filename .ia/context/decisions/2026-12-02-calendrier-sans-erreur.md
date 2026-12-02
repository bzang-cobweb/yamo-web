# `2026-12-02` — Calendriers : ne pas se tromper de jour ni d'offre

- **Type** : décision
- **Complète** : 2026-12-02-calendrier-jour-selectionne.md, 2026-12-02-calendrier-mes-offres.md
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « avec cet affichage on peut facilement se tromper »,
  puis « comment ne pas se tromper également sur les offres » ; propositions : jour choisi bien visible, grille fixe,
  date dans « Bloquer », demandes regroupées par offre, offre nommée dans Accepter et Refuser ; réponse : « Oui, tout ».
- **Ce qui est retenu** :
  - Le jour montré : noir, chiffre blanc (comme toute sélection), la couleur de son état en trait sous le chiffre.
    Aujourd'hui : un point sous le chiffre (`MonthGridCell.focused`, `today`).
  - Le titre et la grille restent fixes en haut, en cases moins hautes (`MonthGrid compact`) ; la légende et le jour
    défilent dessous.
  - « Bloquer le mercredi 2 décembre », « Débloquer le … », et la confirmation avec la date
    (`offer::booking.calendar.day_format`, fr/en/de).
  - Toutes ses offres : le jour sert `groups`, une offre par groupe (photo, titre, titre composé, lien vers son
    calendrier au même mois), d'abord celles qui attendent une réponse ; ses cartes sans le titre de l'offre. `items`
    reste servi à plat pour les anciennes versions de l'app. L'en-tête d'une offre reste collé en haut tant qu'on lit
    ses demandes.
  - Accepter et Refuser nommaient déjà l'offre (titre), le membre et les dates (sous-titre) : rien à changer, vérifié
    dans le simulateur.
- **Motif** : éviter d'agir sur le mauvais jour ou la mauvaise offre.
- **Portée** : web (`OfferCalendar`, textes `offer::booking.calendar`, `OfferCalendarApiTest`) ; app (`MonthGrid`,
  `OfferCalendarScreen`, types, test).
- **Tranché par** : l'humain (choix dans le chat) ; l'ordre des offres, l'en-tête collé, les cases moins hautes :
  décidé seul.
