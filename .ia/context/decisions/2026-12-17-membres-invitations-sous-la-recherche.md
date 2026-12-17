# `2026-12-17` — « Membres » : les invitations en attente sous la recherche, « Inviter un membre » au menu ⋮

Remplace : 2026-12-14-bloc-invitations.md

- **Type** : décision
- **Question posée** : « j'aimerais mettre invitation en attente dans la page membres avec un menu 3 petits points qui a
  un lien pour ajouter un membre. mais comment voir cette liste des attentes dans la page des membres ? », trois
  propositions (en tête de liste, lien sous la recherche, onglets) ; choix « proposition 2 » (humain, chat du
  2026-12-17).
- **Décision** :
  - sur « Membres » d'un partenaire, pour un administrateur, sous la recherche, un lien « Invitations en attente », une
    boîte d'envoi et leur nombre en pastille ; il ouvre la liste des invitations de ce partenaire ; sans invitation
    ouverte, aucun lien ;
  - le menu ⋮ de « Membres » : « Inviter un membre », son formulaire en panneau ;
  - le bloc « Invitations en attente » de la page du partenaire est retiré, et « Inviter un membre » quitte la liste des
    invitations ;
  - un simple membre : ni lien ni menu.
- **Mécanisme** : `PartnerMembersListing::topLinkFor()` (`list`, `filter`, capacité de l'app du 2026-12-13),
  `headerActionsFor()`, `managed()` ; `PartnerSpaceMenu::page()` sans bloc ; `PartnerInvitationsListing` sans
  `createFor()`. Aucun changement d'app.
- **Portée** : serveur ; test `PartnerInvitationTest`.
- **Tranché par** : humain.
