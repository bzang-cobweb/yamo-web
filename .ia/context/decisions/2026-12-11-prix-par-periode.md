Remplacée par : 2026-12-12-retrait-prix-par-periode.md

# `2026-12-11` — Prix par période d'une offre meublée

- **Type** : décision
- **Question posée** : point 7 des propositions pour « Mes offres » (« prix par période depuis le calendrier »), retenu
  par l'humain dans le chat le 2026-12-11 (« tous les points en mode nuit excepte le 11 »).
- **Décision** : une offre meublée a des prix par période (table `offer_prices` : premier et dernier jour compris, prix
  d'un jour ; migration additive). Sur la page de l'offre, une entrée « Prix par période » (« Le même prix tous les
  jours » ou « 2 périodes à venir ») ouvre la liste servie `offer.prices` de ses périodes à venir, chacune
  « Supprimer » ; « Ajouter une période » ouvre le formulaire `offer.price` (du, au, prix par jour). Deux périodes ne se
  chevauchent pas (refus qui nomme l'autre période) : pour changer un prix, on supprime et on ajoute. Le total d'un
  séjour compte chaque jour au prix de sa période, sinon au prix de l'offre (ou au prix figé à l'envoi, pour une
  modification), avant la réduction (décision 2026-12-11-reductions-semaine-mois).
- **Motif** : la demande. **Pas depuis le calendrier** : le panneau d'un jour n'a qu'un bouton servi (« Bloquer » /
  « Débloquer ») ; un second bouton, ou un choix de plusieurs jours sur la grille, demanderait un changement de l'app
  (règle serveur-d'abord). Une liste et un formulaire servis, depuis la page de l'offre, n'en demandent aucun.
- **Portée** : `OfferPrice`, `Offer::prices`, `OfferPriceForm`, `OfferPriceRequest`, `OfferPriceListing`,
  `OfferPriceController` (routes `api.v1.offers.prices.store|destroy`, garde `update`), `StayPricing::quote`,
  `OfferSpaceMenu` ; textes `offer::offer.prices.*`. Serveur seulement.
- **Corollaires** : la fiche et la carte montrent toujours le prix de l'offre (« dès … » n'est pas calculé) ; la grille
  du calendrier ne montre pas les prix. À voir de jour, avec un changement de l'app si besoin.
- **Tranché par** : session de nuit (lecture retenue d'un point validé par l'humain).
