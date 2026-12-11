# `2026-12-11` — Dupliquer une offre depuis sa page

- **Type** : décision
- **Question posée** : point 8 des propositions pour « Mes offres », retenu par l'humain dans le chat le 2026-12-11
  (« tous les points en mode nuit excepte le 11 »).
- **Décision** : « Dupliquer » dans le menu ⋮ de la page d'une offre (`POST /v1/offers/{offer}/duplicate`), pour son
  propriétaire qui a le droit d'ajouter une offre. La copie est un **brouillon** : ses titres suivis de « (copie) »,
  sa description, son prix, ses caractéristiques et règles (`details`), son adresse et son indication, ses blocs
  d'informations, ses photos. Elle n'emporte ni réservations, ni avis, ni jours bloqués, ni abonnement, ni dates
  d'affichage ou de mise en avant, ni compteurs. Après l'envoi : retour à « Mes offres » avec « Offre dupliquée : la
  copie est en brouillon dans « Mes offres ». »
- **Motif** : la demande ; un hôte avec plusieurs logements proches n'a pas à tout ressaisir. Brouillon : il relit avant
  de publier (et l'abonnement se prend à la publication, comme pour une offre neuve).
- **Portée** : `OfferService::duplicate`, `OfferPolicy::duplicate`, `OfferController::duplicate`, route
  `api.v1.offers.duplicate`, `OfferSpaceMenu` ; serveur seulement (le menu ⋮ et ses envois sont déjà servis).
- **Corollaires** : l'entrée est proposée aussi sur une offre qui a des réservations en cours (la copie n'en a pas).
- **Tranché par** : session de nuit (lecture retenue d'un point validé par l'humain).
