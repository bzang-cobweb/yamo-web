Remplacée par : 2026-12-03-partenaire-page-sans-membres-statistiques.md

# `2026-12-03` — « Membres » et « Statistiques » sur la page d'un partenaire

- **Type** : décision
- **Complète** : 2026-11-27-mes-partenaires-membres.md, 2026-11-27-mes-partenaires-statistiques.md (leur place change)
- **Question posée** : l'humain, dans le chat, le 2026-12-03 : « déplacer les liens membres et statistiques dans le
  détail d'un partenaire » ; proposition : le serveur les sert en liens sur sa page, l'app sait les afficher, et ils
  sortent du menu ⋮ des cartes ; réponse : « Oui, fais-le ».
- **Ce qui est retenu** :
  - `PartnerResource` sert à ses comptes `panels` : `[{label: « Membres », name: partner.members}, {label:
    « Statistiques », name: partner.statistics}]`. Le menu ⋮ des cartes de « Mes partenaires » n'a plus que Modifier,
    Messages (s'il y a un fil) et Supprimer.
  - App (`PartnerDetails`) : capacité générique, les panneaux servis en lignes après le contact (libellé, chevron) ; une
    ligne ouvre le panneau de l'app de ce nom (`ActionPanel`) par-dessus la page ; un nom inconnu de l'app : pas de
    ligne. Pas dans le panneau « Info » d'une notification de partenaire, qui a déjà « Membres ».
- **Motif** : la demande.
- **Portée** : web (`PartnerResource`, `MyPartnerListing`, `MyPartnerApiTest`, `PartnerApiTest`) ; app
  (`PartnerDetails`, `types.ts`, `NotificationDetailScreen`, `PartnerScreens.test.tsx`). Redéploiement de l'app : une
  app plus ancienne n'affiche pas ces liens.
- **Tranché par** : l'humain (accord dans le chat).
