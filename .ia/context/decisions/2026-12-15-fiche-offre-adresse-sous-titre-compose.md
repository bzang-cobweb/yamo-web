Remplacée par : 2027-01-01-fiche-sans-adresse-sous-titre-compose.md

# `2026-12-15` — Fiche d'une offre : l'adresse sous le titre composé

- **Type** : décision
- **Question posée** : « page détail offre afficher l'adresse après le titre composé » (humain, chat du 2026-12-15).
- **Décision** : sur la fiche d'une offre, sous le titre, le titre composé (« Location meublée · Studio · Douala »), puis
  l'adresse sur sa propre ligne (« Boulevard de la Liberté, Akwa, 00237 Douala, Cameroun »), centrées. L'adresse suit la
  même règle que la section « Localisation » : montrée au propriétaire, et aux autres seulement si l'offre l'affiche
  publiquement (décisions 2026-11-21-afficher-adresse et 2026-11-29-consentements) ; cachée, rien n'est ajouté.
- **Motif** : la demande.
- **Portée** : serveur seulement — `OfferDetailResource` (`composed_title` servi sur deux lignes), `OfferDetailApiTest`.
  La section « Localisation » reste.
- **Tranché par** : humain.
