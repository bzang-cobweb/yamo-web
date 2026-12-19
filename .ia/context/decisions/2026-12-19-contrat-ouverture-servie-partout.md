# `2026-12-19` — Contrat « Le serveur dit comment s'ouvre chaque lien », validé

- **Type** : décision
- **Question posée** : le contrat `specs/2026-12-19-ouverture-servie-partout.md` et ses trois points : garder la modale
  (trois façons d'ouvrir), les écrans de l'app en page seulement, les panneaux dédiés hors du chantier ; et la
  différence entre panneau et modale, expliquée.
- **Réponse de l'humain** : « garder les trois, je valide le contrat ».
- **Ce qui est retenu** :
  - Tout lien servi porte `opens_in` : `page`, `sheet` (panneau à la hauteur du contenu) ou `modal` (feuille plein écran
    avec sa propre pile). Cinq sortes de cibles : formulaire, liste servie, page servie, profil d'un membre, écran de
    l'app (celui-ci en page seulement).
  - L'app a un seul ouvreur et un hôte de panneaux à sa racine ; tous les endroits passent par eux.
  - Le serveur fabrique ses liens par un seul endroit (`AppScreen`) et sert `opens_in` explicitement, égal au
    comportement actuel à la livraison.
  - Sans `opens_in` (une app ou un serveur plus ancien), chaque endroit garde son comportement d'aujourd'hui.
  - Les panneaux dédiés (« Avis », « Membres », « Statistiques », « Info » d'un fil) restent hors du chantier.
- **Portée** : app (ouvreurs, hôte de panneaux), serveur (`AppScreen`, liens servis).
- **Tranché par** : humain
