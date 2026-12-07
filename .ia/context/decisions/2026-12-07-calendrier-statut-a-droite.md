# `2026-12-07` — Calendrier : le statut d'une carte à droite, centré en hauteur

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-07 : « mettre le statut à droite aligner verticalement ». Le
  changement de l'app a été présenté, puis accepté : « Oui, modifie l'app ».
- **Ce qui est retenu** :
  - **Serveur.** `ListItem::tagRight()` sert le statut avec `position: 'right'`. Les cartes du calendrier l'emploient
    (`OfferCalendar::cards`).
  - **App.** Une carte sans photo dont le statut porte `position: 'right'` le place à droite du titre et du
    sous-titre, centré en hauteur sur eux, au lieu de sa ligne au-dessus du titre (`ListItemCard`). Les boutons restent
    dessous.
  - **Les autres listes** ne changent pas.
- **Motif** : la demande.
- **Portée** : web (`ListItem`, `OfferCalendar`, `OfferCalendarApiTest`) ; app (types, `ListItemCard`,
  `OfferCalendarScreen.test`).
- **Tranché par** : l'humain
