# `2026-12-02` — « Demandes en conflit » au lieu de « Chevauchement »

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « est-ce que les gens vont comprendre le terme
  chevauchement ? » ; propositions : « Dates en conflit », « Conflit », « Demandes en conflit », « Double demande » ;
  réponse : « demandes en conflit ».
- **Ce qui est retenu** :
  - Légende des calendriers et pastille des lignes d'offres : « Demandes en conflit » (en : « Conflicting requests »,
    de : « Konkurrierende Anfragen »), clé `offer::booking.calendar.legend.conflict`.
  - Plus de « chevaucher » dans les textes montrés : « 2 autres demandes portent sur ces dates et seront refusées. »
    (`profile.accept_overlaps`) ; « Ces dates sont déjà prises par un séjour accepté ou un jour bloqué : … »
    (`accept_unavailable`) ; en et de de même.
- **Motif** : un mot compris de tous, qui dit qu'il y a un problème à régler.
- **Portée** : web (textes `offer::booking`, `OfferCalendarApiTest`, `BookingAvailabilityTest`) ; app (données du test
  du calendrier seulement).
- **Tranché par** : l'humain (choix dans le chat) ; la reformulation des deux phrases : décidé seul.
