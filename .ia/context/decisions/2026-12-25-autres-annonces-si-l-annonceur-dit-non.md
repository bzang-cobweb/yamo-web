# `2026-12-25` — « Voir d'autres annonces » aussi quand l'annonceur refuse, ne répond pas ou annule

- **Type** : décision
- **Question posée** : la session, le 2026-12-25 : proposer d'autres annonces au client refusé, annulé ou resté sans réponse ?
- **Décision** : la page d'une réservation montre au client « Voir d'autres annonces » (même région, même type : location, location
  meublée, colocation ou vente) quand elle est refusée, expirée ou
  annulée par l'annonceur, comme elle le fait déjà quand Stay l'annule.
- **Tranché par** : humain, 2026-12-25 (« L'ajouter », puis « Même type »).
- **Motif** : le client doit chercher ailleurs, parfois la veille de son arrivée.
- **Portée** : `Booking::isLostForGuest()`, serveur seulement ; toutes les réservations, anciennes comprises.
- **Complément du même jour** (« le mettre en bouton ? », « ok mais prévoir que le texte peut être long et passer sur 2 lignes selon la
  langue ») : c'est le bouton du bas de la page, et non plus un lien en haut ; son texte ne dit plus la région. Dans l'app, un bouton du bas sait
  ouvrir une liste et ses filtres, et tout bouton d'envoi met un texte long sur deux lignes, centré.
- **Corollaires** : rien quand le client a annulé lui-même, rien chez l'annonceur.
