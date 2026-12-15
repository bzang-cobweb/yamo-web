# `2026-12-15` — Panneau d'un formulaire sans titre : `navigation_title` servi vide

- **Type** : décision
- **Question posée** : « enlever le titre du panel » (humain, chat du 2026-12-15), sur le formulaire « Rendre
  indisponible le … » du calendrier d'une offre.
- **Décision** : un formulaire qui sert `navigation_title: ''` (chaîne vide, et non `null`) s'ouvre dans un panneau
  sans titre dans sa barre (la croix seule, sans bordure) ; son titre reste en tête du contenu. `null` garde le
  comportement d'avant : le titre du formulaire dans la barre. Premier usage : `offer.calendar.block`, la date
  (« Rendre indisponible le mardi 22 décembre ») en titre du formulaire.
- **Motif** : la demande ; le serveur ne pouvait pas servir une barre vide (l'app retombait sur le titre du formulaire).
- **Portée** : serveur — `OfferBlockDayForm`, test du calendrier ; app — `formTitle` (`ProfileFormScreen`) et l'en-tête
  de `DynamicForm`, tests. Capacité générique : tout formulaire peut la servir.
- **Corollaires** : changement côté app accordé par la demande explicite de l'humain (règle serveur d'abord).
- **Tranché par** : humain.
