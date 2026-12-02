# `2026-12-02` — Calendrier de toutes mes offres : des points, plus de couleurs

- **Type** : décision
- **Remplace en partie** : 2026-12-02-calendrier-mes-offres.md (l'état d'un jour entre plusieurs offres, la légende)
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « est-ce que les couleurs verte, rouge et orange sur le
  calendrier sont vraiment nécessaires ? » ; proposition : les garder dans le calendrier d'une offre, des points dans
  celui de toutes les offres ; réponse : « Oui, fais-le ».
- **Ce qui est retenu** :
  - Calendrier de toutes ses offres : cases neutres (`state: free`, `past` gardé) ; un point rouge (`dot: danger`) si
    l'une de ses offres a un chevauchement ce jour-là, sinon orange (`dot: warning`) si une demande y attend une
    réponse ; rien pour un jour seulement accepté ou bloqué. Légende : deux points, « Demande à traiter »,
    « Chevauchement ».
  - Calendrier d'une offre : les couleurs restent (occupation d'un logement).
  - Aujourd'hui : le chiffre en gras, et son point seulement s'il n'en a pas déjà un (app, `MonthGrid`).
  - La légende mixte « Demande acceptée » (`any_accepted`) est retirée, devenue inutile.
- **Motif** : pour un agent, presque chaque jour était vert ; seuls les jours à traiter comptent ici, le détail est dans
  les lignes des offres.
- **Portée** : web (`OfferCalendar`, textes `offer::booking.calendar.legend`, `OfferCalendarApiTest`) ; app
  (`MonthGrid`, test).
- **Tranché par** : l'humain (accord dans le chat) ; aujourd'hui en gras : décidé seul.
