# `2026-12-28` — La recherche filtre les locations meublées par dates

- **Type** : décision
- **Demande de l'humain** : « quand afficher les champs dates ? », « Préparer le contrat », « ne pas faire un filtre voyageur », « Valider le
  contrat » (chat du 2026-12-28), avec l'accord de modifier l'app.
- **Décision** :
  - « Arrivée » et « Départ » s'affichent quand « Location meublée » est le seul type choisi. Sinon ils sont cachés et ne filtrent rien.
  - Restent les annonces libres à ces dates et dont la durée minimum est respectée. Une demande en attente ne retire pas l'annonce ; des dates
    occupées cachées par l'annonceur, si.
  - Les deux dates vont ensemble : une seule ne s'applique pas, l'app demande l'autre.
  - Pas de filtre « Voyageurs ».
- **Motif** : pour savoir si un meublé était libre, il fallait ouvrir chaque annonce puis « Réserver ».
- **Portée** : `OfferAvailability::whereFree()` partage ses règles avec `conflicts()` ; `RentalDomain::filters()` ; dans l'app,
  `FilterScreen.tsx` lie toute période servie (`calendar.after`) et `ClearDate.tsx` efface une date facultative.
- **Corollaires** : une règle de disponibilité qui change se change dans `OfferAvailability`, pour « Réserver » et la recherche ensemble.
- **Tranché par** : l'humain.
