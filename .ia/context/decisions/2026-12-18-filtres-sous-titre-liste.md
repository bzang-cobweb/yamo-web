# Panneau des filtres d'une liste privée : son titre en sous-titre

- **Date** : 2026-12-18
- **Statut** : active
- **Tranché par** : demande de l'humain (v1), exécutée en mode nuit
- **Demande** : « Mes réservations filtres mettre mes réservations comme sous-titre du panel filtres, appliquer le même
  principe sur tous les filtres non publiques » ; « s'assurer bien que seules les annonces que le membre a réservé sont
  proposées ».

## Décision

`Listing::filtersSubtitleFor()` : le titre de la liste (selon ses filtres) pour une liste qu'un visiteur ne voit pas,
rien pour une liste publique ; servi en `filters_subtitle` quand la liste a des filtres.

Le filtre « Annonce » de « Mes réservations » ne propose déjà que les annonces réservées par le compte
(`bookedOffers`) : vérifié par un test.

**Levée le 2026-12-18 (accord de l'humain)** : `FilterSheet` reçoit `filters_subtitle` de la liste et le montre sous
« Filtres ».
