# Apparition et vue : deux mesures différentes dans les carrousels

- **Type** : décision
- **Date** : 2026-12-20
- **Tranché par** : humain, chat du 2026-12-20 (« attention il y'a une différence entre vue et apparition, apparition ca veut dire que le partenaire est dans la liste random du carousel, pareil pour les annonces dans la liste random des carousel de la region. vue ca veut dire visible dans le carousel »)

## Décision

- **Apparition** : l'élément est tiré dans la liste au hasard d'un carrousel, qu'il soit à l'écran ou non. Comptée par
  le serveur au tirage : `partner_daily_stats.home_appearances` (carrousel des partenaires de l'accueil),
  `offer_daily_stats.region_appearances` (carrousel de la région d'une annonce).
- **Vue** : l'élément est visible dans le carrousel (au moins la moitié, une seconde ; décision 2026-12-20-vues-reelles).
  Le dernier d'un carrousel n'a pas de vue tant qu'on n'y fait pas défiler.
- Statistiques : « Carrousel de l'accueil sur 30 jours : 12 apparitions · 5 vues · 1 clic » (partenaire) ;
  « Carrousel de sa région sur 30 jours : 12 apparitions · 5 vues » (annonce).
- Rien ne compte pour son propriétaire ni pour les comptes d'un partenaire.

## Portée et corollaires

- Précise la décision 2026-12-20-vues-reelles : le serveur ne compte plus de **vue** au tirage, mais compte les
  **apparitions** des carrousels.
- Le bloc « À la une », « En vedette dans la région » et la recherche restent en vues seules.
- Migrations additives ; rien avant le 2026-12-20.
