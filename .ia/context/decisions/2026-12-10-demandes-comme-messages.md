# `2026-12-10` — Les cartes de « Demandes reçues » comme celles de « Messages »

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-10 : « demandes recues cards comme cards messages ».
- **Décision** : une carte de « Demandes reçues » prend la forme d'une carte de « Messages » :
  - en tête, le membre qui demande : sa photo (selon sa confidentialité), sinon l'icône d'utilisateur, son nom, et la
    date de la dernière activité dessous ;
  - dessous, où en est la demande et le logement, comme sur « Messages » (« Demande de visite · Studio meublé à Akwa »,
    « Demande de séjour acceptée · … ») ;
  - puis les dates (« Visite le 11 déc. 2026 », « Séjour du … au … ») ;
  - le dernier message en italique, les non lues en pastille.
  Plus de pastille de statut (il est dans la ligne sous le membre) ni de lien sur le nom.
- **Motif** : la demande ; une même forme pour les échanges avec un membre.
- **Portée** : serveur seulement (`OfferRequestItem`, `ReceivedBookingListing::item`). Le calendrier de l'offre reprend
  cette carte (décision 2026-11-22-calendrier-carte-demandes-recues), sans message, date ni non lues : il perd aussi la
  pastille de statut à droite, et le titre de l'offre en ligne grise, que la ligne sous le membre donne déjà.
- **Tranché par** : l'humain (demande), session (le calendrier suit la liste).
