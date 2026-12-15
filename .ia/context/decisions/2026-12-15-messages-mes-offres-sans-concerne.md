# `2026-12-15` — « Messages » de « Mes offres » : « Concerne » fixé à « Offres » et caché

- **Type** : décision
- **Question posée** : « dans mes offres -> messages on affiche le filtre concerne pourtant on est dans les offres.
  vérifier aussi côté mes partenaires » (humain, chat du 2026-12-15).
- **Décision** : la liste « Messages » de la barre de « Mes offres » (`offer.messages`) fixe « Concerne » à « Offres » :
  le filtre est caché, les sujets des offres (Réservation, Pack, Question) et leurs statuts restent proposés, comme dans
  « Messages » de la page d'une offre. Un « Concerne » envoyé à la main ne la fait pas sortir de ses offres. Un
  `ConversationListing` peut désormais fixer son « Concerne » (`ownAbout()`) : il le sert caché, et ne sert que ses
  sujets, toujours visibles (sans `depends_on` ni `visible_when` sur « Concerne »).
- **Filtres non partagés** (« s'assurer que les filtres ne sont pas partagés alors qu'ils ne devraient pas ») : l'app
  garde les filtres choisis par nom de liste ; un lien qui sert un `filter` les remplace. Chaque liste ouverte depuis un
  contexte (page d'une offre, d'un pack, d'un partenaire) a déjà son nom à elle et sert son filtre ; les listes du profil
  ne sont ouvertes que depuis le profil. L'onglet « Messages » ne sert donc pas de filtre : en servir un effacerait ceux
  choisis à chaque changement d'onglet.
- **Mes partenaires** : rien à corriger ; il n'a pas de liste « Messages » à lui (la carte d'un partenaire ouvre son fil).
- **Motif** : la demande.
- **Portée** : serveur seulement — `ConversationListing`, `MyOfferConversationListing`, `OfferListing`, `BookingApiTest`,
  `OfferApiTest`.
- **Tranché par** : humain.
