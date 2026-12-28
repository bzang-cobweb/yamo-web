# `2026-12-28` — « Dates » d'une réservation à modifier garde tout son texte

- **Type** : décision
- **Demande de l'humain** : « Corriger » (chat du 2026-12-28), après le constat que le bloc ne montrait que l'arrivée.
- **Décision** : un lien de menu dont l'API sert `description_full: true` garde toute sa ligne grise ; servi pour le bloc « Dates » qui ouvre
  « Modifier ». Le calendrier d'une fin de période s'ouvre sur le mois de la date choisie, sinon sur celui du lendemain du début.
- **Motif** : le départ, la durée et le nombre de personnes ne se lisaient nulle part ailleurs sur la page.
- **Portée** : exception servie à 2026-12-05-menu-deuxieme-ligne-coupee.md, qui reste la règle ; `ProfileMenuLink`, `BookingSpaceMenu`,
  `CalendarDateField`.
- **Corollaires** : un autre lien peut demander tout son texte sans toucher à l'app.
- **Tranché par** : l'humain.
