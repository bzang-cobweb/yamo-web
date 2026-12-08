Remplacée par : 2026-12-08-cartes-sans-texte-avant-statut.md

# `2026-12-08` — Cartes « Demandes » et « Mes réservations » : « Demande de séjour / de visite » en texte avant le statut

Remplace (en partie) : 2026-11-21-reservations-statut-coeur.md (le statut sur la photo dans « Mes réservations »)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-08 : « cards demandes et mes réservations mettre demande de
  visite ou demande de séjour avant le statut », puis « le texte demande de visite/séjour n'est pas un tag », et « Oui,
  modifie l'app ».
- **Ce qui est retenu** :
  - Serveur : une carte peut servir `tag_text` (`ListItem::tagText()`), un texte à mettre avant le statut, sur sa
    ligne. « Demandes reçues » et « Mes réservations » servent « Demande de séjour » ou « Demande de visite ». Dans « Mes
    réservations », le statut quitte la photo pour cette ligne, au-dessus du titre. Les cartes du calendrier ne le
    servent pas (« Séjour · du … » dit déjà le type).
  - App : la ligne du statut montre ce texte en gras et en noir (« texte en gras et noir », même jour), avant la
    pastille, centré en hauteur avec elle.
- **Motif** : la demande.
- **Portée** : web (`packages/form` `ListItem`, `BookingListing`, `ReceivedBookingListing`, `OfferCalendar`) ; app
  (`ListItemCard`, types) : une nouvelle version, accord donné.
- **Tranché par** : l'humain
