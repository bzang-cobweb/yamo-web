# `2026-12-17` — « Membres » et « Informations » : le nom du partenaire sous le titre

- **Type** : décision
- **Question posée** : « page membres mettre le nom du partenaire en sous-titre », puis « faire pareil pour la page
  informations » (humain, chat du 2026-12-17).
- **Décision** : sous le titre de la barre de « Membres » d'un partenaire, son nom ; de même sous « Invitations en
  attente », qu'on ouvre depuis « Membres » (décidé seul, par cohérence), et sous « Informations ».
- **Mécanisme** : `subtitleFor()` de `PartnerMembersListing` et `PartnerInvitationsListing` (capacité de l'app déjà là) ; `PartnerSpaceMenu::information()` (`subtitle`).
- **Portée** : serveur seulement ; tests `PartnerInvitationTest`, `PartnerSpaceApiTest`.
- **Tranché par** : humain (la liste des invitations : décidé seul).
