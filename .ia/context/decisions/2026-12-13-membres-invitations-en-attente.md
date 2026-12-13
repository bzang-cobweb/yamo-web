Remplacée par : 2026-12-14-bloc-invitations.md

# `2026-12-13` — « Membres » : « Invitations en attente » en lien sous la recherche

- **Type** : décision
- **Question posée** : « enlever le lien invitations en attente sur le menu parce que je crois qu'un lien est affiché
  sous la recherche », puis, après une ligne grise proposée : « non mettre comme invitations reçues sous la recherche »
  (humain, chat du 2026-12-13).
- **Décision** : sur la page « Membres » d'un partenaire, pour un administrateur, un lien « Invitations en attente » sous
  la recherche, avec une enveloppe et leur nombre en pastille, comme « Invitations reçues » sur « Mes partenaires » ; il
  ouvre la liste des invitations de ce partenaire. Aucun lien sans invitation ouverte, ni pour un simple membre.
  L'entrée « Invitations en attente » du menu ⋮ est retirée (il reste « Inviter un membre »).
- **Mécanisme** : règle générale — le lien sous la recherche (`top_link`) peut ouvrir une liste servie avec ses filtres
  (`list`, `filter`, `link: /lists/…`) ; l'app pose les filtres puis ouvre la liste, comme les liens des menus.
- **Portée** : serveur (`Listing::topLinkFor` doc, `PartnerMembersListing`, test) ; app (`ProfileListScreen`, type,
  test). Changement d'app demandé par l'humain.
- **Tranché par** : humain.
