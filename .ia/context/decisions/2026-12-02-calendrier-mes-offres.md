# `2026-12-02` — « Mes offres » : un onglet Calendrier dans la barre du bas, toutes ses offres

- **Type** : décision
- **Complète** : 2026-12-02-barre-mes-offres.md, 2026-11-19-contrat-calendrier-offre.md
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « ajouter une icone calendrier dans le menu footer pour
  gérer le calendrier » ; deux options présentées (une offre au choix, toutes les offres) ; réponse : « ce calendrier
  permet d'avoir une vue mensuel avec un affichage des réservations », lue comme toutes les offres sur un mois.
- **Ce qui est retenu** :
  - La barre du bas de « Mes offres » : Mes offres, Calendrier (icône calendrier), Notifications. L'onglet est servi
    (`screen: calendar`, `endpoint: /v1/my-offers/calendar`).
  - `GET /api/v1/my-offers/calendar?month=` : un mois de toutes ses offres du pays courant. Un jour prend l'état le
    plus fort de ses offres (chevauchement, accepté, en attente) ; le chevauchement se juge offre par offre ;
    « Bloqué » seulement si toutes ses offres le sont. En tête « Toutes mes offres » et leur nombre ; la légende dit
    « Demande acceptée » quand il y a séjours et visites.
  - `GET /api/v1/my-offers/calendar/{date}` : le panneau du jour, les demandes de toutes ses offres, chacune avec le
    titre de son offre en ligne grise, Accepter et Refuser tant qu'elles attendent ; ni Bloquer ni Débloquer (un jour
    se bloque dans le calendrier de son offre, menu ⋮ de la carte, gardé).
  - App : `OfferCalendarScreen` lit une adresse servie (`endpoint`) et s'affiche dans l'onglet sans sa barre du haut
    (`embedded`) ; `ListSection` connaît l'écran `calendar`. Une app plus ancienne ne propose pas l'onglet.
- **Motif** : la demande ; la vue d'ensemble par mois des réservations.
- **Portée** : web (`OfferCalendar`, `OfferCalendarController`, routes, `OfferListing::sectionTabsFor`, textes
  `offer::booking.calendar`, `RouteGuardTest`, tests) ; app (`ListSection`, `OfferCalendarScreen`, `useOfferCalendar`,
  `OfferService`, types, tests).
- **Tranché par** : l'humain (demande et réponse dans le chat) ; l'état d'un jour entre plusieurs offres, l'absence de
  blocage dans cette vue, le titre de l'offre sur les cartes : décidé seul.
