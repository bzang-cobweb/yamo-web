Remplace : 2026-11-19-favoris-recherche-filtres.md (la recherche et les filtres de l'accueil dans les favoris)

# `2026-12-01` — Une liste de favoris ouverte n'a ni recherche ni filtres

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-01 : « est-ce que j'ai vraiment besoin des filtres et de la
  recherche ? » ; recommandation de les retirer (une liste tient en quelques offres, vues d'un coup d'œil ; la
  recherche de l'onglet Recherche sert à fouiller) ; réponse : « oui, retire-les ».
- **Ce qui est retenu** : `WishlistOffersListing` (`offer.wishlist`) ne sert plus de texte de recherche ni les filtres
  de l'accueil ; seul le champ caché de la liste reste. Une recherche ou un filtre envoyés quand même sont ignorés.
  Vaut pour les listes nommées et « Récemment consultés ». L'app n'affiche plus ni la barre ni « Filtres », sans
  changement de son côté.
- **Motif** : la demande.
- **Portée** : web (`WishlistOffersListing`, `OfferFavoriteApiTest`).
- **Tranché par** : l'humain (accord dans le chat)
