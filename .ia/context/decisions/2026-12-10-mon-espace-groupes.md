Remplacée en partie par : 2026-12-10-mes-avis-proprietaire.md (« Client », « Annonceur »)


# `2026-12-10` — « Mon espace » titré par groupe : Voyageur, Hôte, Partenaires

Remplace en partie : 2026-11-21-menu-profil-sans-groupes.md (pour « Mon espace » seulement)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-10, après le schéma d'une nouvelle répartition : « partenaires
  n'est pas en relation avec hôtes », puis « ok rajoutes les groupes et écris le contrat ».
- **Décision** :
  - Le menu de « Mon espace » (`GET /v1/auth/me/menu/space`) est servi avec `grouped: true` : l'app met un titre au-dessus
    de chaque groupe, dans l'ordre servi : « Voyageur » (réservations, avis à donner, favoris), « Hôte » (offres, demandes
    reçues), « Partenaires » (mes partenaires).
  - Le groupe des partenaires s'appelle « Partenaires » (« Partners », « Partner ») au lieu de « Partenaire ».
  - Le menu du profil reste une seule liste, sans titres.
- **Motif** : un partenaire n'est pas une affaire d'hôte ; les titres rendent la séparation visible.
- **Portée** : web (`ProfileMenuService::submenu`, textes du module Partner) ; app : `ProfileMenuLinks` (`grouped`),
  `SpaceScreen`, type `ProfileSubMenu.grouped` — changement de l'app demandé par l'humain.
- **Tranché par** : l'humain
