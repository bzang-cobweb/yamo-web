# `2026-12-20` — Statistiques du carrousel de partenaires de l'accueil, sur 30 jours

- **Type** : décision
- **Question posée** : « faire la même chose pour les partenaires avec le carousel à l'accueil » (humain, chat du
  2026-12-20), après les statistiques des zones de mise en avant des annonces (décision
  2026-12-20-statistiques-zones-mises-en-avant).
- **Décision** : un partenaire compte, jour par jour, ses apparitions dans le carrousel de partenaires de l'accueil et
  ses ouvertures depuis ce carrousel (pas pour ses comptes rattachés, comme ses vues et clics). On les voit sur les 30
  derniers jours, « 12 apparitions · 3 ouvertures », dans « Statistiques » de sa page et sur sa page « En vedette »
  (une fois un abonnement « En vedette » demandé, contrat 2026-12-20-partenaire-en-vedette ; d'abord posée sur sa page
  « Abonnement », déplacée là quand la mise en avant d'un partenaire est devenue un abonnement). La page « Partenaires » n'est pas ce carrousel. Ses totaux (vues, clics) restent.
- **Mécanisme** : nouvelle table `partner_daily_stats` (`home_views`, `home_clicks`) ; `PartnerStatistics` ;
  `PartnerService::shown()` compte les apparitions du carrousel ; `POST /partners/{id}/click` avec `from=home` ; l'app
  l'envoie quand la page est ouverte depuis le carrousel de l'accueil.
- **Portée** : serveur (`PartnerStatistics`, `PartnerService`, `PartnerController`, `PartnerSpaceMenu`, textes
  `partners.home_stats`, `.appearances`, `.openings`, `PartnerSpaceApiTest`) et app (`PartnersStrip`, `openPartnerDetail`,
  route `/partners/[id]`, `PartnerDetailScreen`, `PartnerService.click`), accordé par la demande.
- **Tranché par** : humain.
