# `2026-12-20` — Statistiques des deux zones de mise en avant de l'accueil, sur 30 jours

- **Type** : décision
- **Question posée** : « ajouter les statistiques sur ces 2 zones à l'accueil » (le bloc « À la une » et la tête du
  carrousel de sa région) ; choix : apparitions et ouvertures, sur les pages « À la une » / « En vedette » ; puis
  « rajouter aussi sur les statistiques mais le faire sur 30 jours seulement » (humain, chat du 2026-12-20).
- **Décision** :
  - **Compter**, jour par jour : une apparition chaque fois que l'annonce, à la une, est servie dans le bloc « À la une »
    de l'accueil, ou, en vedette, dans le carrousel de sa région ; une ouverture chaque fois que sa fiche est ouverte
    depuis une de ces cartes alors qu'elle est toujours mise en avant. Pas pour son propriétaire, comme les vues.
  - **Montrer**, sur les 30 derniers jours seulement : « 12 apparitions · 3 ouvertures », sur la page « À la une » ou
    « En vedette dans la région » de son abonnement, et dans « Statistiques » une ligne par zone où elle a un abonnement
    (« Bloc « À la une » sur 30 jours », « En vedette dans la région sur 30 jours »).
- **Mécanisme** : migration additive `featured_views`, `featured_clicks`, `boosted_views`, `boosted_clicks` sur
  `offer_daily_stats` ; `OfferCounterService` (zone en option) ; les cartes de ces zones servent
  `/offers/{id}?from=featured|boosted` ; l'app renvoie `from` avec l'ouverture (`POST /offers/{id}/click`), une zone
  inconnue est ignorée. La recherche n'est pas une de ces zones.
- **Portée** : serveur (`OfferStatistics`, `OfferCounterService`, `OfferController`, `OfferBrowseListing`,
  `OfferSpaceMenu`, textes `offer.stats.*`, `OfferStatisticsTest`) et app (`OfferCard`, route `/offers/[id]`,
  `OfferDetailScreen`, `OfferService.click`), changement accordé par la demande.
- **Tranché par** : humain.
