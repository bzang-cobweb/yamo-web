# `2026-12-02` — Légendes des calendriers : les mots des statuts

- **Type** : décision
- **Remplace en partie** : 2026-12-02-demandes-en-conflit.md (« Demandes en conflit »),
  2026-12-02-calendrier-sans-titre.md (« Demande à traiter », « Demande acceptée »)
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « Pourquoi pas donc simplement En conflit, En attente,
  Acceptée et bloqué ? ».
- **Ce qui est retenu** : les légendes des deux calendriers et la pastille des lignes d'offres disent « En conflit »,
  « En attente », « Acceptée », « Bloqué » (en : Conflict, Pending, Accepted, Blocked ; de : Konflikt, Ausstehend,
  Angenommen, Gesperrt), séjours comme visites. Les clés `legend.visit_accepted`, `visit_pending`, `to_handle`,
  `booked` sont retirées ; `OfferCalendar::legend()` ne dépend plus du type de demande.
- **Motif** : la demande ; les mêmes mots que les statuts des demandes.
- **Portée** : web (`OfferCalendar`, textes `offer::booking.calendar.legend`, `OfferCalendarApiTest`) ; app (données du
  test du calendrier).
- **Tranché par** : l'humain (demande dans le chat)
