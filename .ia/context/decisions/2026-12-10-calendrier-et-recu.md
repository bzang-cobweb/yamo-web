# `2026-12-10` — « Ajouter au calendrier » et « Reçu » sur une réservation acceptée

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-10, a retenu les points 6 (« Ajouter au calendrier », fichier
  .ics) et 8 (un reçu) des améliorations ; exécutés en mode nuit.
- **Décision** :
  - Sur la page d'une réservation acceptée, après ses blocs : « Ajouter au calendrier » (tant qu'elle n'est pas
    terminée) et « Reçu », au client et au propriétaire.
  - Ce sont des liens signés vers le web (`/bookings/{id}/calendar.ics`, `/bookings/{id}/receipt`), valables 30 jours,
    ouverts par l'app dans le navigateur du téléphone (`expo-router` ouvre tout lien `https` avec `Linking.openURL`) :
    aucun changement de l'app. Safari propose d'ajouter le `.ics` au calendrier.
  - Le `.ics` : un événement sur la journée, de l'arrivée au départ (un séjour) ou le jour de la visite ; l'adresse si
    elle est montrée.
  - Le reçu : une page imprimable (bouton « Imprimer »), sans bibliothèque PDF (aucune dépendance la nuit) : la
    référence, la date d'émission, l'offre, les dates, le statut, le client, l'hôte, les voyageurs, le prix comme sur la
    page de la réservation.
  - Une réservation qui n'est pas acceptée (ou terminée) : 404, même avec un lien signé.
- **Motif** : servir ces deux documents sans toucher l'app ; la signature tient lieu de garde, le lien n'étant donné
  qu'aux deux parties.
- **Portée** : `BookingLinks`, `BookingCalendarController`, `BookingReceiptController`, `Modules/Offer/routes/web.php`
  (`signed:relative`), `resources/views/booking-receipt.blade.php`, `BookingSpaceMenu::documents`, `RouteGuardTest` ;
  textes `booking.space.add_to_calendar`, `booking.space.receipt`, `booking.receipt.*`.
- **Corollaires** : un lien partagé donne le reçu à qui l'a, pendant 30 jours (ni coordonnées ni adresse sur le reçu ;
  l'adresse dans le `.ics` seulement si elle est montrée). Un vrai PDF demanderait une dépendance : à décider de jour.
- **Tranché par** : l'humain (les points), session de nuit (liens signés, page imprimable, 30 jours).
