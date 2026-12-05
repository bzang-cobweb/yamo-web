Remplacée en partie par : 2026-12-05-premier-abonnement-a-tout-moment.md

Remplacée en partie par : 2026-12-05-page-offre.md
# `2026-12-03` — « Prolonger » une offre depuis « Mes offres »

- **Type** : décision
- **Complète** : 2026-12-03-periode-a-la-publication.md (son « Reste à faire »)
- **Question posée** : l'humain, dans le chat, le 2026-12-03 : « ajouter l'action prolonger dans mes offres ».
- **Ce qui est retenu** :
  - Dans le menu ⋮ d'une carte de « Mes offres », « Prolonger », pour son auteur, sur une offre publiée dont la période
    est dans ses 7 derniers jours (ceux du compte à rebours), finie, ou sans dates. Pas pour une période à venir ni loin
    de sa fin.
  - Prolonger : une période qui court s'allonge de la durée du réglage (« Durée d'affichage d'une offre », 90 jours sans
    réglage), son début gardé ; finie ou sans dates, une nouvelle période commence aujourd'hui. Le message dit la
    nouvelle fin : « Affichage prolongé jusqu'au 2 mars 2027. »
  - Sans paiement, c'est gratuit. Le jour des paiements, payer appellera la même prolongation (`extendDisplay()`).
  - Le calcul est dans le trait `HasDisplayPeriod` (`canExtendDisplay()`, `extendedDisplayEnd()`, `extendDisplay()`),
    prêt pour les partenaires.
- **Défaut retenu sans question** : la fenêtre des 7 derniers jours (sinon on prolongerait sans fin à l'avance) ; un
  autre compte reçoit 404, comme pour les autres actions sur une offre.
- **Motif** : la demande ; l'auteur renouvelle lui-même, sans le back-office.
- **Portée** : web (`HasDisplayPeriod`, `OfferPolicy::extend`, route `POST v1/offers/{offer}/extend`,
  `OfferController::extend`, `OfferListing`, traductions `offer.list.extend` et `offer.list.extended` des trois
  langues ; test `OfferVisibilityApiTest`). Servi par le serveur, sans redéploiement de l'app ; vu dans le simulateur
  (menu), prolongation non envoyée depuis l'app.
- **Tranché par** : l'humain (demande dans le chat).
