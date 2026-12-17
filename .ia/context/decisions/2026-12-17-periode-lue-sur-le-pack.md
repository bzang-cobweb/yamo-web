# `2026-12-17` — La période d'une offre ou d'un partenaire est celle de son pack : plus de colonnes de dates

- **Type** : décision
- **Question posée** : « je viens de valider le paiement pour le partenaire test pk mais sa période a commencé hier »,
  puis « il faut donc supprimer les colonnes dates de partners ? », « que se passe-t-il si on enlevait une offre d'un
  pack ? », « quelle est la meilleure solution selon toi ? » ; recommandation (supprimer, en chantier) ; réponse :
  « Just the removal » (humain, chat du 2026-12-17).
- **Décision** : `offers` et `partners` n'ont plus `starts_at` ni `expires_at`. Leur période est celle de leur pack ;
  sans pack, aucune période, donc jamais affichés. Plus de copies à tenir à jour (entrée, sortie, validation,
  prolongation, suppression du pack), plus de divergence possible (« test pk » : la copie du partenaire vidée au
  back-office, le pack gardant sa période gratuite).
  - `starts_at` et `expires_at` restent lisibles sur le modèle, lus sur le pack (chargé d'office). Les poser écrit les
    dates du pack ; sans pack, il faut les deux dates, et il en reçoit un à lui, d'une place.
  - Un partenaire sans achat sur son pack n'a encore « aucun abonnement » (son premier se choisit à tout moment).
  - Back-office : les dates d'un partenaire, celles de son pack, modifiables ; celles d'une offre en lecture seule (les
    changer changerait toutes les offres du pack).
  - Un pack peut être sans détenteur (un partenaire sans administrateur).
- **Données** : avant le retrait, les copies concordaient avec leur pack (0 écart en local) ; les partenaires qui avaient
  des dates sans pack (6 en local) reçoivent un pack à eux avec leurs dates ; les dates d'une offre sans pack (jamais
  affichée) partent.
- **Mécanisme** : concern `DisplaysPackPeriod` (Offer, Partner, `$with` et `$appends`) ; `HasDisplayPeriod` filtre par
  `subscriptionPack` (plus de `displayHolderColumn`) ; `SubscriptionPack::syncMembers()` ne recopie plus ;
  `joinPack`/`leavePack` sans dates ; `Partner::hasNoSubscriptionYet()` ; migration
  `2026_12_24_101100_read_display_period_on_pack` (réversible).
- **Remplace** : la copie des dates du pack sur ses membres (contrat 2026-12-14-abonnements-packs) ; 2026-12-15-offre-affichee-seulement-dans-un-pack
  devient vraie par construction.
- **Portée** : serveur seulement, migration de données ; tests `CountryAndDisplayPeriodTest`, `OfferApiTest`,
  `OfferResourceTest`, `OfferReviewsAndAccessTest`.
- **Tranché par** : humain.
