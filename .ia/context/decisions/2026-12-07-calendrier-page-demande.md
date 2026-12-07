# `2026-12-07` — Calendrier : une demande ouvre sa page ; le lien vers un formulaire reste possible dans l'app

Remplacée par : 2026-12-07-calendrier-page-courte.md

Remplace : 2026-12-07-calendrier-panneau-demande.md (le panneau `offer.booking.calendar`), sauf pour l'app

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-07 : « la réservation depuis le calendrier ouvrir une page pas
  un formulaire mais garder la possibilité d'ouvrir un formulaire par le lien ».
- **Ce qui est retenu** :
  - La ligne d'une demande dans le panneau d'un jour du calendrier ouvre **la page de la demande**
    (`/profile/menu/booking.{id}`, décision 2026-12-07-page-demande), comme ses cartes.
  - Le formulaire `offer.booking.calendar` est retiré.
  - **L'app garde** le changement d'`ITEM_LINK` : une ligne ou une carte peut toujours ouvrir un formulaire servi sur
    un enregistrement (`/profile/<formulaire>?record=<id>`), si le serveur le sert un jour.
- **Motif** : la demande.
- **Portée** : web (`OfferCalendar`, `OfferServiceProvider`, `OfferCalendarApiTest`) ; l'app ne change plus.
- **Tranché par** : l'humain
