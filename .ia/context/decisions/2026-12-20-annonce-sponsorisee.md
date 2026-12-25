Remplacée (en partie) par : 2026-12-25-sponsorise-dore.md

# `2026-12-20` — « Sponsorisé » sur une annonce placée par sa mise en avant

- **Remplace** (en partie) : `2026-11-19-contrat-vedette-favoris.md` (« aucun badge »).
- **Type** : décision
- **Question posée** : « faut-il afficher une information sur la carte d'une annonce dans la partie publique si elle est
  à la une ou en vedette ? », puis « oui, fais-le avec « Sponsorisé » » (humain, chat du 2026-12-20).
- **Décision** : une pastille grise « Sponsorisé » (« Sponsored », « Gesponsert ») en haut à gauche de la photo, le cœur
  restant à droite, sur les cartes placées en tête par un abonnement : les épinglées de la recherche (« À la une », puis
  « En vedette » de la région) et les annonces en vedette en tête du carrousel de leur région. Pas dans le bloc « À la
  une » de l'accueil (son titre le dit), ni sur la fiche, ni dans les favoris.
- **Motif** : la transparence : leur place est payée, le visiteur doit le savoir.
- **Portée** : serveur (`OfferBrowseListing::item` et `zoneItem`, texte `offer.sponsored`, `HomeApiTest`) et app
  (`OfferCard` affiche la pastille servie sur la photo, `HomeScreen.test`), accordé par la demande.
- **Tranché par** : humain.
