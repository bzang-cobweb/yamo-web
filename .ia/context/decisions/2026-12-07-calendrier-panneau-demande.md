# `2026-12-07` — Calendrier : une demande s'ouvre dans un panneau (membre, dates, boutons)

Remplacée par : 2026-12-07-calendrier-page-demande.md (sauf le changement d'ITEM_LINK dans l'app, gardé)

Remplace (en partie) : 2026-12-07-page-demande.md (depuis le calendrier, la ligne ouvrait la page de la demande)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-07 : « depuis calendrier, faire un panel qui ouvre une
  réservation quand on clique. ce panel contient juste le membre, les dates et les boutons nécessaires ».
- **Ce qui est retenu** :
  - **La ligne d'une demande** dans le panneau d'un jour du calendrier ouvre le formulaire servi
    `offer.booking.calendar` (`?record=` la demande), dans un panneau à sa hauteur.
  - **Son contenu** :
    - le titre « Demande de séjour » (ou de visite), et le statut dessous ;
    - le membre (nom affiché) et les dates (période, personnes), à lire ;
    - en attente : « Accepter », envoyé tel quel (`POST /bookings/{booking}/accept`), et « Refuser », qui ouvre son
      formulaire (motif facultatif) ;
    - séjour terminé : « Laisser votre avis » ou « Modifier votre avis », tant qu'il est modifiable ;
    - sinon, aucun bouton.
  - **Qui l'ouvre** : seul le propriétaire de l'offre (404 sinon).
- **Motif** : la demande.
- **App** (accord de l'humain, « Oui, modifie l'app ») : `ITEM_LINK` accepte aussi le lien d'un formulaire servi sur un
  enregistrement (`/profile/<formulaire>?record=<id>`), pour les lignes du calendrier et les cartes des listes. Le
  formulaire s'ouvre dans son panneau.
- **Portée** : web (`BookingCalendarForm`, `OfferCalendar`, `OfferServiceProvider`, `OfferCalendarApiTest`) ; app
  (`ListService::ITEM_LINK`, `ItemLink.test`).
- **Tranché par** : l'humain (demande) ; session (le contenu des boutons)
