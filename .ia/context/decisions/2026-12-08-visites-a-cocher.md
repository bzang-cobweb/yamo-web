# `2026-12-08` — « Accepter » une visite : les autres visites du jour en liste à sélectionner

Remplace : 2026-11-22-accepter-autres-visites.md et 2026-11-22-accepter-visites-note-case.md (une case « Accepter aussi
les N autres visites de ce jour », décochée, et sa note)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-08 : « ajouter le même champ pour les demandes de visite en
  conflit. avec le helper les demandes sélectionnées seront acceptées ».
- **Ce qui est retenu** : le formulaire d'acceptation d'une visite sert, quand d'autres visites attendent le même jour,
  une liste `other_visits` comme celle des séjours en conflit : libellé « N demandes en conflit », aide « Les demandes
  sélectionnées seront aussi acceptées. », une case par visite (le membre, puis « Visite · le … » dessous), toutes
  sélectionnées. En acceptant, les sélectionnées sont acceptées aussi, avec le même message ; les autres restent en
  attente. Un envoi sans la liste garde l'ancien `accept_other_visits`.
- **Décidé seul** : toutes sélectionnées par défaut, « le même champ » que les conflits (l'ancienne case était
  décochée).
- **Motif** : la demande.
- **Portée** : web seulement (`BookingAcceptForm`, `BookingController::answer`, `BookingService::answer`, traductions).
- **Tranché par** : l'humain (demande dans le chat)
