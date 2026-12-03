# `2026-12-03` — Une offre hors de sa période d'affichage : hors des listes, sa fiche s'ouvre sans réservation

- **Type** : décision
- **Complète** : 2026-12-03-periode-affichage-toujours.md
- **Question posée** : l'humain, dans le chat, le 2026-12-03 : « Pour les offres, est-ce une bonne idée de les afficher
  mais de ne pas permettre qu'on puisse les réserver ? » ; proposition : pas dans les listes, mais la fiche accessible
  (lien partagé, favoris) sans réservation ; réponse : « Oui fait ce partage. on ne considère plus la contrainte paiement
  activé dans les requêtes de visibilité. »
- **Ce qui est retenu** :
  - Deux règles dans `Offer` : `viewableByOthers` (publiée, du pays courant, auteur identifié) pour ouvrir sa fiche ;
    `visibleToOthers` (la même, dans sa période d'affichage) pour les listes (accueil, recherche, carrousels, villes) et
    pour réserver, écrire, noter, mettre en favori.
  - Hors de sa période, pour les autres, sa fiche s'ouvre : en tête une section « Disponibilité », « Cette offre n'est
    plus disponible pour le moment. » ; ni « Réserver » ni « Envoyer un message » ; ses avis se lisent, on n'en donne
    pas. Le clic ne compte pas, et elle n'entre pas dans « Récemment consultés ».
  - Favoris : elle reste dans les listes de favoris, avec la pastille grise « Plus disponible » ; on la retire (nouvelle
    règle `unfavorite`, pour `DELETE …/favorite`), on ne la range pas. Sur sa fiche, le cœur plein seul, pour la retirer.
  - Le paiement n'entre plus dans aucune requête de visibilité : le bloc « À la une » de l'accueil complète ses places
    avec les mieux notées, paiement appliqué ou non (avant : vedettes seules).
- **Défaut retenu sans question** : la mention en section de la fiche (texte servi, sans changement de l'app) plutôt
  qu'en pastille sur la photo, que le cœur occupe pour un membre.
- **Motif** : un lien partagé ou un favori ne mène plus à une erreur ; les listes ne montrent que ce qui se réserve.
- **Portée** : web (`Offer::scopeViewableByOthers`/`isViewableByOthers`, `OfferPolicy::show`/`favorite`/`unfavorite`,
  route `v1.offers.favorite.destroy`, `OfferCounterService::click`, `OfferDetailResource`, listes et service des favoris,
  `OfferBrowseListing::featuredOffers`, traductions `offer.unavailable.*` et `offer.section_titles.availability` des trois
  langues ; tests `OfferVisibilityApiTest`, `HomeApiTest`). Servi par le serveur, sans redéploiement de l'app.
- **Tranché par** : l'humain (accord dans le chat).
