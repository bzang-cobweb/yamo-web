# `2026-12-12` — « Messages » d'une offre : la liste « Messages », l'offre et « Concerne » cachés

- **Type** : décision
- **Question posée** : « faire la même chose pour messages », puis « sur le lien messages le deuxieme label doit être x
  messages non lus ; sur la liste des messages le filtre concerne doit pas être visible vu que ça concerne l'offre et
  les filtres dépendant de l'offre doit être visibles » (humain, chat du 2026-12-12).
- **Décision** :
  - « Messages » de la page d'une offre ouvre la liste « Messages » du profil, même titre, limitée à cette offre par
    son filtre caché `offer`, ni visible ni effaçable.
  - Ce filtre fixe « Concerne » sur les offres : « Concerne » est caché ; les sujets des offres (réservations,
    messages sur l'offre…) et le statut d'un sujet seul restent proposés, comme dans le profil.
  - Aucun sujet n'est coché d'avance : la liste montre les fils de ses réservations et les messages des visiteurs.
  - En deuxième ligne du lien, « 3 messages non lus » : la somme des messages non lus de ces conversations, comme le
    titre de la liste ; rien quand il n'y en a pas.
- **Motif** : la demande ; une seule liste, la même partout, sans choix qui n'a pas de sens pour une offre.
- **Portée** : `ConversationListing` (`filterUsing(…, about:)`, `filtersFor`, `applyFilters`), `OfferServiceProvider`,
  `Offer::unreadMessages`, `OfferSpaceMenu::page` ; serveur seulement (l'app garde la valeur d'un filtre caché et s'en
  sert pour afficher les filtres qui en dépendent).
- **Corollaires** : un fil de réservation non lu compte aussi sous « Réservations » (en conversations non lues).
- **Tranché par** : humain.
