# `2026-12-14` — « Inviter un membre » : un lien avec une icône sous la recherche des invitations

Remplace (en partie) : 2026-12-14-bloc-invitations.md (« Inviter un membre » dans le menu ⋮ de la liste)

- **Type** : décision
- **Question posée** : « déplacer le lien inviter un membre sous la recherche et mettre une icône » (humain, chat du
  2026-12-14).
- **Décision** : dans la liste « Invitations en attente » d'un partenaire, « Inviter un membre » est le lien sous la
  recherche, précédé d'une silhouette avec un « + » (`person.badge.plus` sur iOS, `person_add` sur Android) ; il ouvre
  le formulaire d'invitation dans un panneau ; envoyé, la liste se recharge. Plus de menu ⋮ sur cette liste.
- **Mécanisme** : règle générale — le lien de création d'une liste peut dépendre de ses filtres (`Listing::createFor`),
  être lié à un enregistrement (`record` : son formulaire en panneau) et porter une icône.
- **Portée** : serveur (`Listing`, `ListingResource`, `PartnerInvitationsListing`, test) ; app (`ProfileListScreen`,
  type, test). Changement d'app demandé par l'humain.
- **Tranché par** : humain.
