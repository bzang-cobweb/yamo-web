# `2026-12-07` — Calendrier : une demande ouvre sa page courte (membre, dates, statut, boutons)

Remplace : 2026-12-07-calendrier-page-demande.md (la ligne ouvrait la page complète)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-07 : « depuis calendrier, ouvrir une page pas un formulaire
  qui affiche le membre, les dates, le statut et les boutons selon les règles établies ».
- **Ce qui est retenu** :
  - **Le lien.** La ligne d'une demande, dans le panneau d'un jour du calendrier, ouvre la page courte de la demande :
    le sous-menu servi `booking.{id}.calendar` (`BookingSpaceMenu::calendarLink`).
  - **En tête** :
    - la photo du membre (sinon l'icône d'image manquante) et son nom affiché ;
    - les dates et les personnes ;
    - la pastille du statut.
  - **En bas**, les boutons de la page de la demande, mêmes règles (décision 2026-12-07-page-demande). Côté
    propriétaire :
    - en attente : « Accepter » et « Refuser » ;
    - séjour terminé : « Laisser / Modifier votre avis ».
  - **Le menu ⋮** : « Voir la demande », qui ouvre la page complète.
  - **Pas de lignes ni de « Discussion »** sur cette page.
- **Motif** : la demande.
- **Portée** : web (`BookingSpaceMenu`, `OfferCalendar`, `OfferCalendarApiTest`). Rien dans l'app : un sous-menu sans
  liens s'affiche déjà.
- **Tranché par** : l'humain
