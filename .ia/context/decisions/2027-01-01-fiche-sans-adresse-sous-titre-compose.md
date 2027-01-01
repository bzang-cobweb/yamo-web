Remplace : 2026-12-15-fiche-offre-adresse-sous-titre-compose.md

# `2027-01-01` — Fiche d'une annonce : plus d'adresse sous le titre composé

- **Type** : décision
- **Question posée** : « enlever l'adresse qui s'affiche sous le titre composé il est déjà dans le bloc localisation »
  (humain, chat du 2027-01-01).
- **Décision** : sur la page d'une annonce, sous le titre, le titre composé seul (« Location meublée · Studio · Douala »).
  L'adresse ne se lit plus que dans le bloc « Localisation », avec la même règle qu'avant (montrée ou cachée).
- **Motif** : elle était affichée deux fois.
- **Portée** : serveur seulement — `OfferDetailResource` (`composed_title` sur une ligne), `OfferDetailApiTest`.
- **Tranché par** : humain.
