# Annonces : les clics depuis le carrousel de sa région, et des chiffres toujours cohérents

- **Type** : décision
- **Date** : 2026-12-20
- **Tranché par** : humain, chat du 2026-12-20 (« oui, compter aussi les clics du carrousel de la région » ; « comment peut on avoir 1 vue et 0 apparition sur le carousel […] elles doivent rester cohérentes »)

## Décision

- Le lien d'une carte du carrousel d'une région dit d'où elle s'ouvre : `?from=region`, ou `?from=boosted` quand elle y
  est en vedette. Ouverte de là, elle compte un clic du carrousel (`offer_daily_stats.region_clicks`), en vedette ou non.
  « Statistiques » : « Carrousel de sa région sur 30 jours : 12 apparitions · 5 vues · 1 clic ».
- L'app accepte toute zone servie dans le lien d'une carte (`?from=<zone>`) et la renvoie à l'ouverture ; le serveur
  ignore celles qu'il ne connaît pas.
- **Cohérence** : une vue suppose une apparition. L'app ne recompte les vues d'un carrousel que pour un nouveau tirage
  reçu du serveur (une nouvelle réponse de l'accueil ou des partenaires), plus au simple retour sur l'onglet. Il y a
  donc au plus une vue par apparition, et au plus un clic du carrousel par clic.

## Portée et corollaires

- Les données locales comptées avant les colonnes du carrousel ont été alignées (vues du carrousel ≥ vues en vedette
  dans la région, apparitions ≥ vues) ; en production, rien à reprendre (l'app n'est pas déployée).
- Modification de l'app : accord donné par la demande.
