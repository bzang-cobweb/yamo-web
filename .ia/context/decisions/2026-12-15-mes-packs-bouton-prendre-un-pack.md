# `2026-12-15` — « Voir les packs » en bouton sur « Mes packs », plus de lien « Packs » dans l'espace annonceur

- **Type** : décision
- **Question posée** : « faut-il déplacer le lien prendre un pack en un bouton toujours visible sur la page mes
  packs ? » ; l'agent a proposé trois changements et le report de l'accroche ; l'humain : « Oui, fais les trois avec
  l'accroche reportée » (chat du 2026-12-15).
- **Décision** :
  1. « Mes packs » a en bas un bouton « Voir les packs », toujours visible (packs ou non), qui ouvre « Packs » (les
     formules des offres). D'abord « Prendre un pack », renommé : « on perd la possibilité de voir les différents packs »
     → « Voir les packs » dit qu'on vient comparer, prendre une formule restant confirmé (« Option 1, renomme en Voir les
     packs »).
  2. « Prendre un pack » n'est plus dans le menu ⋮ de « Mes packs ».
  3. L'espace annonceur n'a plus de lien « Packs » : « Mes packs » est la seule entrée, sous « Mes offres » ; on y prend
     un pack. L'espace partenaire garde « Tarifs ».
  Sans aucun pack, la deuxième ligne de « Mes packs » reprend l'accroche des formules qu'avait le lien retiré (« Essai
  gratuit pendant 6 mois » ou « À partir de … par mois ») ; avec des packs, « 1 en attente · 2 en cours » comme avant,
  rien quand tous sont finis. Le texte de la liste vide ne renvoie plus à « Tarifs » : « Aucun pack pour l'instant. »
  La page d'une offre garde son lien « Pack » et son bouton « Prendre un pack ».
- **Remplace** : le lien « Tarifs » / « Packs » de l'espace annonceur (décision 2026-12-14-tarifs-espace-annonceur, et
  « aussi le lien » de 2026-12-15-tarifs-des-offres-packs).
- **Mécanisme** : serveur — `MyPackListing::footerFor()` (« Voir les packs », `pack.see` fr, en, de ; lien
  `/lists/subscription.pricing.offer`), `hasAny()`, plus de
  `headerActionsFor()` ; le lien `offer_pricing` retiré d'`OfferServiceProvider`, la ligne de `my_packs` ; `pack.empty`
  (fr, en, de). App : le bouton du bas d'une liste ouvre aussi une liste servie (`/lists/…`, `LIST_LINK` partagé par
  `ListService`) ; il ne s'ouvrait pas.
- **Portée** : serveur et app ; tests `OfferApiTest`, `MyPacksTest`, `PackPurchaseTest`, `ProfileListScreen`.
- **Tranché par** : humain.
