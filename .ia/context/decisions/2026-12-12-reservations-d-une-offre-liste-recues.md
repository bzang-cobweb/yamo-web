# `2026-12-12` — « Réservations » d'une offre : la liste « Réservations reçues », l'offre cachée

Confirme : 2026-12-08-reservations-d-une-offre-sans-filtre-offre.md (l'offre reste cachée).

- **Type** : décision
- **Question posée** : « page de détail de l'offre lien réservations renvoit à la liste réservations reçues mais pour
  cet offre », puis « le filtre offre ne doit pas être visible et ne peut pas être effacer » (humain, chat du 2026-12-12).
- **Décision** : « Réservations » de la page d'une offre ouvre la liste « Réservations reçues » : même titre, mêmes
  filtres de période, de statut et de type, limitée à cette offre par un filtre **caché**, ni visible ni effaçable. Une
  offre sans réservation est acceptée par ce filtre : sa liste est vide, pas celle de toutes ses offres.
- **Motif** : la demande ; une seule liste, la même partout.
- **Portée** : `ReceivedBookingListing` (plus de titre propre à une offre ; `filtersFor` cache l'offre ; options du
  filtre « Offre ») ; serveur seulement.
- **Corollaires** : la période d'ouverture et le résumé du jour restent calculés sur l'offre choisie (décision
  2026-12-11-reservations-d-une-offre-comme-la-liste). Le nom du lien sur la page reste « Réservations ».
- **Tranché par** : humain.
