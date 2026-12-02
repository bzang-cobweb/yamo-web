# `2026-12-02` — Filtre « Statut » des demandes : le statut affiché

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « pourquoi une réservation terminée apparait avec le
  filtre statut accepté » ; constat : la pastille montre le statut réel (acceptée et passée : « Terminée »), le filtre
  lisait le statut enregistré, encore « accepted » tant que `booking:complete` n'est pas passé.
- **Ce qui est retenu** : `BookingFilters::applyStatuses` filtre sur le statut affiché : « Acceptée » = acceptée et pas
  passée (`open`), « Terminée » = `completed()`, « Expirée » = `expired()`, « En attente » = `awaitingAnswer()` (comme
  avant), les autres sur le statut enregistré. Vaut pour « Mes réservations » et « Demandes reçues ».
- **Motif** : une demande ne doit pas apparaître sous un filtre qui contredit sa pastille.
- **Portée** : web (`BookingFilters`, `BookingApiTest`). Rien dans l'app.
- **Tranché par** : décidé seul (défaut constaté, l'humain a signalé le symptôme).
