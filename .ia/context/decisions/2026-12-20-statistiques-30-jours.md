# `2026-12-20` — Statistiques : le total et les 30 derniers jours, plus de 7 jours

- **Remplace** (en partie) : `2026-12-11-statistiques-offre.md` (le total, les 7 et les 30 derniers jours).
- **Type** : règle
- **Question posée** : « j'ai dit que je ne veux pas la statistique sur 7 jours », puis, pour les annonces aussi, « Oui,
  partout » (humain, chat du 2026-12-20).
- **Décision** : dans « Statistiques » d'une annonce comme d'un partenaire, « Vues » et « Clics » disent « 63 au total ·
  20 sur 30 jours » ; les zones de mise en avant et le carrousel de l'accueil, sur 30 jours aussi. Aucun chiffre sur 7
  jours.
- **Portée** : serveur seulement — `OfferSpaceMenu::statistics`, `PartnerSpaceMenu::statistics`, textes
  `offer.stats.recent` et `partners.recent` ; tests `OfferStatisticsTest`, `OfferSpaceApiTest`, `PartnerSpaceApiTest`.
- **Tranché par** : humain.
