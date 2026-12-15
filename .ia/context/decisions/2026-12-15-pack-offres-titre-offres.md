# `2026-12-15` — Liste des offres d'un pack : « Offres du pack » en titre, le nom du pack dessous

- **Remplace** (en partie) : `2026-12-15-pack-offres-titre-sans-menu.md` — seulement le titre ; l'absence de menu ⋮, de
  lien « Messages » et d'en-tête avant la recherche reste.
- **Type** : décision
- **Question posée** : « garder pack dans le titre ? », puis « "Offres" avec le nom du pack dessous quelle est la
  meilleure solution ? » → « Offres », fait ; puis « on peut croire que offres on est dans une offre ? » → « Offres du
  pack » recommandé, « oui, mets "Offres du pack" » (humain, chat du 2026-12-15).
- **Décision** : la liste des offres d'un pack (`offer.pack`) a pour titre « Offres du pack » (« Pack listings »,
  « Angebote im Paket », clé `pack.offers_title`) ; dessous, dans la barre, en petit, le nom du pack. Le lien de la page
  du pack reste « Offres » (`pack.offers_link`) : là, on sait qu'on est dans le pack. Sans pack choisi, le titre de la
  liste reste celui par défaut.
- **Motif** : « Pack · Offres » se lisait mal ; « Offres » seul se confondait avec « Mes offres » ou la page d'une
  offre, le nom du pack dessous étant petit et souvent lui-même « Pack 3 offres ». « Offres du pack » dit ce qu'est la
  page ; le nom dessous dit lequel.
- **Écart assumé** : le titre diffère du libellé du lien qui y mène (« Offres »), contrairement aux pages ouvertes depuis
  la page d'une offre (décision 2026-12-15-page-offre-titres-des-pages), parce que « Offres » seul y prête à confusion.
- **Portée** : serveur seulement — `OfferPackListing::titleFor`, `subscription.php` (fr, en, de), `MyPacksTest`,
  `PackPurchaseTest`.
- **Tranché par** : humain.
