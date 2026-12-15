# `2026-12-15` — « Offres » d'un pack : « Pack · Offres » en titre, sans menu ⋮
Remplacée en partie par : 2026-12-15-pack-offres-titre-offres.md (le titre seulement)

- **Type** : décision
- **Question posée** : « pages offres pack ajouter offres comme sous-titre de la page et enlever le menu », puis « titre
  plutôt pack . offres » (humain, chat du 2026-12-15).
- **Décision** : la liste des offres d'un pack (`offer.pack`) a pour titre « Pack · Offres », sans sous-titre ; elle n'a
  plus de menu ⋮. Ce qu'il contenait reste ailleurs : « Renommer » (lien « Nom »), « Paiement » et « Supprimer » sur la
  page du pack ; « Prolonger ce pack » dans le bouton du bas d'« Offres » (quand on ne peut plus y ajouter d'offre) et
  dans le fil du pack.
- **Lien « Messages » sous la recherche** : retiré aussi (« garder le bouton ajouter des offres ou alors remplacer le
  lien messages sous la recherche », puis « Oui, le retirer ») ; « Messages » est sur la page du pack, avec ses non lus.
  Le bouton du bas « Ajouter des offres » (ou « Prolonger ce pack ») reste.
- **En-tête avant la recherche** : retiré (« est-ce qu'on a besoin du contenu avant la recherche dans la page pack
  offres ? », « oui, fais les trois ») : son nom, sa taille, son prix et son statut sont dans l'en-tête de la page du
  pack, d'où l'on vient. Le compte « x/y offres » reste au-dessus des cartes ; le nom du pack est sous « Pack · Offres »,
  en petit, dans la barre.
- **Motif** : la demande ; le menu, le lien et l'en-tête doublaient la page du pack.
- **Portée** : serveur seulement — `OfferPackListing` (`titleFor`, `headerActionsFor`, `topLinkFor` retiré, `introFor` vide, `subtitleFor`), `MyPacksTest`, `PackPurchaseTest`.
- **Tranché par** : humain.
