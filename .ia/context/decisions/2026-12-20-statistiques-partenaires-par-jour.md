# `2026-12-20` — Statistiques d'un partenaire : ses vues et clics par jour, le total et les 30 derniers jours

- **Type** : décision
- **Question posée** : « où sont passées les simples colonnes qui comptent les vues et les clics dans partenaires ? »
  (elles sont dans `partners`), puis « mais offer_daily_stats les a lui », puis « j'ai dit que je ne veux pas la
  statistique sur 7 jours » (humain, chat du 2026-12-20).
- **Décision** : comme une annonce, un partenaire compte aussi toutes ses vues et tous ses clics jour par jour
  (`partner_daily_stats.views`, `.clicks`, en plus de `home_views`, `home_clicks`) ; ses totaux de `partners` restent.
  Dans « Statistiques » : « Vues » et « Clics » disent « 63 au total · 20 sur 30 jours », sans les 7 jours.
- **Portée** : serveur seulement — migration additive, `PartnerStatistics`, `PartnerService` (`countViews`, `click`),
  `PartnerSpaceMenu::statistics`, textes `partners.recent` ; `PartnerSpaceApiTest`.
- **Tranché par** : humain.
