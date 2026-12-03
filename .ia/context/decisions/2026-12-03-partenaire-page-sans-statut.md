Remplace : 2026-11-24-partenaire-page-statut.md

# `2026-12-03` — Page d'un partenaire : plus de pastille de statut

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-03 : « retires le statut dans la page de détail d'un
  partenaire ».
- **Ce qui est retenu** : `PartnerResource` ne sert plus `status` sur la page d'un partenaire, même à ses comptes ; la
  pastille reste sur sa carte de « Mes partenaires » (décision 2026-12-03-statut-avant-le-titre). Les vues, les clics
  et les membres restent servis à ses comptes.
- **Motif** : la demande.
- **Portée** : web (`PartnerResource`, `PartnerApiTest`). Rien dans l'app : elle n'affiche la pastille que si le
  serveur la sert.
- **Tranché par** : l'humain (demande dans le chat).
