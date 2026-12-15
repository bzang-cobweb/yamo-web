# `2026-12-15` — Calendrier de « Mes offres » : les textes des cartes en entier

- **Type** : décision
- **Question posée** : « mes offres page calendrier cards ne pas tronquer les textes » (humain, chat du 2026-12-15).
- **Décision** : dans le calendrier de toutes ses offres, la carte d'une offre un jour donné montre son titre et son titre
  composé en entier, sur plusieurs lignes au besoin ; plus de coupure à une ligne.
- **Motif** : la demande.
- **Portée** : app seulement — `CalendarOfferRow` (`OfferCalendarScreen`), test. La limite était fixée dans l'app ; le
  changement côté app est accordé par la demande explicite de l'humain (règle serveur d'abord). Les lignes d'agenda
  (`CalendarEntryRow`) ne changent pas.
- **Tranché par** : humain.
