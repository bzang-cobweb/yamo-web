Remplace : 2026-12-03-partenaire-page-membres-statistiques.md

# `2026-12-03` — « Membres » et « Statistiques » restent dans le menu des cartes, pas sur la page

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-03, après avoir vu les deux liens sur la page d'un
  partenaire : « enlever les membres et les statistiques dans la page de détail d'un partenaire ».
- **Ce qui est retenu** : retour à l'état d'avant : `PartnerResource` ne sert plus `panels` ; « Membres » et
  « Statistiques » reviennent dans le menu ⋮ des cartes de « Mes partenaires » (décisions
  2026-11-27-mes-partenaires-membres, 2026-11-27-mes-partenaires-statistiques, 2026-11-27-membres-en-panneau). La
  capacité de l'app (liens de panneaux sur la page) n'a jamais été commitée : retirée.
- **Motif** : la demande ; sans lien sur la page, rien ne doit disparaître : les deux panneaux restent joignables par la
  carte (lecture retenue seule).
- **Portée** : web (`PartnerResource`, `MyPartnerListing`, `MyPartnerApiTest`) ; app inchangée.
- **Tranché par** : l'humain (demande dans le chat) ; le retour dans le menu : décidé seul.
