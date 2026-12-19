# `2026-12-19` — Les réservations déjà faites suivent « Quand montrer l'adresse »

- **Type** : décision
- **Question posée** : « localisation formulaire d'une annonce est respectée ? », « le champ quand montrer l'adresse » ;
  constat : chaque réservation gardait le réglage du moment où elle avait été faite ; « Oui, aligner » (humain, chat du
  2026-12-19).
- **Décision** : quand le propriétaire change « Quand montrer l'adresse » d'une offre, toutes ses réservations déjà
  faites le suivent, acceptées comprises : « Jamais » la retire, « Toujours » ou « Après une réservation acceptée » la
  rend (la seconde toujours tranchée à l'affichage : rien tant que la réservation n'est pas acceptée).
- **Motif** : un propriétaire qui choisit « Jamais » s'attend à ce que l'adresse ne soit plus montrée ; à l'inverse, une
  adresse publique sur la fiche manquait dans une réservation faite avant.
- **Mécanisme** : `Offer::booted()` (`saved`) met `show_address` de ses réservations à jour quand `address_visibility`
  a changé ; un autre changement de l'offre n'y touche pas. Le réglage par réservation (`POST bookings/{id}/address/show|hide`,
  décision 2026-11-21-afficher-adresse), qui n'est servi par aucun écran, vaut jusqu'au prochain changement du réglage de
  l'offre.
- **Portée** : serveur seulement — `Offer`, `BookingThreadTest`.
- **Tranché par** : humain.
