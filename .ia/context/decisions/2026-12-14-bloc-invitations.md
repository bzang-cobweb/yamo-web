Remplacée par : 2026-12-17-membres-invitations-sous-la-recherche.md

# `2026-12-14` — « Invitations en attente » : un bloc sur la page du partenaire, « Inviter un membre » dans sa liste

Remplace : 2026-12-13-membres-invitations-en-attente.md (le lien sous la recherche de « Membres »)

- **Type** : décision
- **Question posée** : « le lien sur la liste des invitations est-il au bon endroit ? peut-être un bloc sur la page de
  détail ? », puis « déplace le lien dans un bloc sur la page du partenaire mais ce bloc doit toujours être visible.
  déplacer inviter un membre dans cette liste » (humain, chat du 2026-12-14).
- **Décision** :
  - sur la page d'un partenaire, pour un administrateur, un bloc « Invitations en attente », toujours là, juste sous
    « Membres », avec un minuteur ; deuxième ligne « 1 invitation en attente », ou « Aucune invitation en attente » ;
    il ouvre la liste des invitations de ce partenaire ;
  - « Inviter un membre » passe du menu ⋮ de « Membres » à celui de la liste des invitations ;
  - « Membres » n'a plus ni lien sous la recherche ni menu ⋮.
- **Décidé seul** : la capacité de l'app « lien sous la recherche vers une liste filtrée » reste, inutilisée pour
  l'instant.
- **Portée** : serveur — `PartnerSpaceMenu`, `PartnerMembersListing`, `PartnerInvitationsListing`, texte
  `invitation.none_short` (fr, en, de), test. Aucun changement d'app.
- **Tranché par** : humain.
