# `2026-12-15` — Page d'une offre : son adresse et sa pastille de statut dans l'en-tête

- **Type** : décision
- **Question posée** : « mettre la pastille statut sur page offre » ; « l'adresse ne s'affiche toujours pas dans la page
  d'une offre » (humain, chat du 2026-12-15).
- **Décision** : sur la page d'une offre (espace annonceur, `offer.{id}`), sous le titre, la ligne du type puis l'adresse
  sur sa propre ligne (jusqu'à trois lignes en tout), comme sur la fiche (décision
  2026-12-15-fiche-offre-adresse-sous-titre-compose) : le propriétaire la voit toujours. L'adresse sans le pays (« Rue
  Njo-Njo 12, 00237 Douala », `Offer::addressLine()`, comme sa carte de « Mes offres ») : « enlever le pays dans
  l'affichage de l'adresse ». Dessous, ses pastilles, les
  mêmes que sur sa carte de « Mes offres » (décision 2026-12-05-deux-pastilles) : son statut, « Brouillon », « Publiée »,
  « Archivée » (`Offer::statusTag()`) ; publiée, son affichage, « Affichée jusqu'au … », « Pas affichée »
  (`Offer::displayTag()`) : « il manque la pastille sur l'affichage ».
- **Motif** : la demande.
- **Portée** : serveur seulement — `OfferSpaceMenu::page()` (`header.subtitle`, `header.subtitle_lines`, `header.tags`),
  `OfferSpaceApiTest`. L'app affiche déjà ces champs (page d'un pack).
- **Tranché par** : humain.
