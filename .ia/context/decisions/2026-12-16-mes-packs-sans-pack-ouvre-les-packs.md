# `2026-12-16` — « Mes packs » : le nombre de packs ; sans pack, « Les packs » directement

- **Type** : décision
- **Question posée** : « lien Mes packs deuxième ligne affiche le nombre de packs ; clic sur mes packs : si pas encore de
  packs ouvre le formulaire directement (comme clic sur voir les packs) ; si au moins 1 pack garde le fonctionnement
  actuel mais renommer le bouton voir les packs » (humain, chat du 2026-12-16). Ajout d'app présenté et accepté (« Oui,
  en panneau ») ; libellé : « Prendre un nouveau pack ».
- **Décision** : dans « Espace annonceur », le lien « Mes packs » a en deuxième ligne le nombre de packs d'offres du
  compte, quels qu'ils soient (« Aucun pack », « 1 pack », « 3 packs »), à la place de « 1 en attente · 2 en cours »
  et de l'accroche des formules. Sans pack, il ouvre « Les packs » dans un panneau (décision
  2026-12-16-les-packs-en-panneau) ; avec au moins un pack, la liste « Mes packs », dont le bouton du bas devient
  « Prendre un nouveau pack » (« Voir les packs » tant qu'il n'y en a aucun).
- **Remplace** : la deuxième ligne de « Mes packs » (décision 2026-12-15-mes-packs-bouton-prendre-un-pack).
- **Mécanisme** : serveur — `ProfileMenuLinks::addList(opens:)` (une autre cible selon le compte, à la place de la
  liste), `OfferServiceProvider` (`my_packs`), `MyPackListing::packCount()` et `footerFor()` ; `runningLine()` retirée.
  App — l'onglet « Mon espace » ouvre un formulaire servi `opens_in: sheet` dans un panneau (`SpaceScreen`), comme la
  page d'une offre.
- **Portée** : serveur et app ; tests `MyPacksTest`, `PackPurchaseTest` ; app `SpaceScreen`. Nouvelle version de l'app
  nécessaire.
- **Tranché par** : humain.
