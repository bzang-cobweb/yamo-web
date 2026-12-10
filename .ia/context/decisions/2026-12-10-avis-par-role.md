# `2026-12-10` — Une entrée d'avis par rôle : « Mes avis » (Client), « Avis clients » (Annonceur)

Remplace en partie : 2026-12-10-mes-avis-proprietaire.md (une seule entrée « Mes avis » pour les deux rôles, sous « Client »)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-10 : « L'annonceur va dans client pour donner un avis ? » ;
  Claude a proposé une entrée par groupe (option 1) ou une entrée hors groupe (option 2) ; l'humain : « Yes, option 1 ».
- **Décision** :
  - « Client » › « Mes avis » : ses avis à donner sur ses séjours, ceux qu'il a donnés, les notes reçues des propriétaires ;
    ouvert sur « À donner » s'il y en a, sinon « Donnés ».
  - « Annonceur » › « Avis clients » (Customer reviews, Kundenbewertungen), dès une demande reçue : ses notes des membres à
    donner et données, les avis des membres sur ses offres ; ouvert sur « À donner » s'il y en a, sinon « Reçus ».
  - Chacune son nombre « N avis à donner » ; le point de l'onglet de l'espace compte les deux.
  - Les mêmes trois listes, filtrées par un filtre caché `role` (`client` par défaut, `advertiser`), porté par les onglets
    du bas ; appliqué dans `constrain` pour s'appliquer même sans filtre.
- **Limite** : les cartes de « À donner » côté annonceur sont celles de « Mes réservations » (l'offre, les dates), sans le
  nom du membre.
- **Portée** : web seulement.
- **Tranché par** : l'humain
