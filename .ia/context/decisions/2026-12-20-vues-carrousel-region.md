# Annonces : les vues dans le carrousel de sa région, comptées à part

- **Type** : décision
- **Date** : 2026-12-20
- **Tranché par** : humain, chat du 2026-12-20 (« dans annonces, compter aussi les vues dans le carrousel de la région »)

## Décision

Une carte d'annonce vue dans le carrousel de sa région à l'accueil (décision 2026-12-20-vues-reelles) compte, en plus de
sa vue, une vue de ce carrousel (`offer_daily_stats.region_views`), en vedette ou non ; en vedette dans la région, elle
compte toujours aussi `boosted_views`. « Statistiques » de l'annonce montre « Carrousel de sa région sur 30 jours :
N vues », pour toute annonce.

## Motif

Comme les partenaires et leur carrousel de l'accueil (`home_views`) : savoir combien de vues viennent de l'accueil.

## Portée et corollaires

- Les vues seules : compter les clics depuis ce carrousel demande que l'app accepte `?from=region` dans le lien d'une
  carte (elle ne reconnaît que `featured` et `boosted`), donc une modification de l'app, non faite sans accord.
- Migration additive (`region_views`, à zéro) ; rien avant le 2026-12-20.
