# `2026-12-03` — Le calendrier d'une offre s'ouvre sur le prochain jour à traiter

- **Type** : décision
- **Complète** : 2026-12-02-menu-carte-sans-demandes-recues.md (« Calendrier » reste dans le menu des cartes)
- **Question posée** : l'humain, dans le chat, le 2026-12-03 : « cards mes offres est-ce une bonne idée de mettre le
  lien calendrier ? » ; réponse : le garder, seul accès au calendrier d'une offre qui n'a rien un jour donné (pour
  rendre ce jour indisponible) ; « ok on le garde ». Puis : « si une offre a des demandes en attente, acceptée,
  annulée, … sur quelle date du calendrier faut-il l'ouvrir ? » ; proposition ci-dessous ; réponse : « Oui, fais-le ».
- **Ce qui est retenu** : « Calendrier » du menu ⋮ d'une carte de « Mes offres » ouvre, à partir d'aujourd'hui, le
  premier jour d'une demande en attente (il faut l'accepter ou la refuser) ; sans demande en attente, aujourd'hui (lien
  sans `?day=`). Première version proposée : le premier jour en conflit d'abord ; l'humain a préféré, le même jour :
  « ouvrir sur le premier jour avec une demande en attente : il faut accepter ou refuser ». Un jour en conflit a
  toujours une demande en attente : il est atteint de la même façon s'il est le premier.
  Les acceptées ne déplacent pas l'ouverture (rien à y faire, leurs points restent visibles dans le mois) ; annulées,
  refusées et expirées ne sont pas dans le calendrier et ne comptent pas.
- **Motif** : ouvrir là où le propriétaire a quelque chose à faire.
- **Portée** : web (`OfferCalendar::nextDayToHandle`, `OfferListing::calendarLink`, calculé seulement pour une offre
  qui a une demande en attente ; `OfferCalendarApiTest`). Dans l'app, l'action de la carte devait accepter `?day=` : décision 2026-12-03-actions-carte-app-link.
- **Tranché par** : l'humain (accord dans le chat).
