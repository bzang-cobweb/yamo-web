Remplacée en partie par : 2026-12-22-abonnement-au-partenaire.md

# `2026-12-17` — Quitter un partenaire, jamais le dernier administrateur

- **Type** : décision
- **Question posée** : « ajouter le lien quitter le groupe. attention à la règle dernier administrateur », puis « mettre le
  lien quitter dans le menu membre » (humain, chat du 2026-12-17).
- **Décision** :
  - dans le menu ⋮ de « Membres », pour tout compte rattaché, « Quitter le partenaire » en rouge (après « Inviter un
    membre » pour un administrateur) ; il ouvre un panneau « Quitter le partenaire » : son nom, ce qui change (« Vous ne
    verrez plus sa page, ses membres ni ses messages… »), puis « Quitter » en rouge ; ensuite, retour au profil (la page du
    partenaire lui est fermée) ;
  - le dernier administrateur ne peut pas partir : le panneau lui dit de nommer d'abord un autre administrateur dans
    « Membres », ou de supprimer le partenaire, sans bouton ; le serveur le refuse aussi (erreur sur `member`) ;
  - s'il détenait le pack du partenaire, un autre administrateur le reprend ;
  - « Vous ne pouvez pas vous retirer vous-même » reste pour « Retirer membre » : on part par « Quitter ».
- **Décidé seul** : le libellé « Quitter le partenaire » (« le groupe » n'est pas un mot de l'app) ; le retour au profil.
- **Mécanisme** : `PartnerService::leave()`, `DELETE /api/v1/partners/{partner}/membership` (`space`),
  `PartnerMemberController::leave()`, `PartnerLeaveForm` (`partner.leave`, suite `profile`),
  `PartnerMembersListing::headerActionsFor()` ; textes
  `member.leave*`, `member.left` (fr, en, de).
- **Portée** : serveur seulement ; tests `PartnerLeaveTest`, `MyPartnerApiTest`, `PartnerSpaceApiTest`.
- **Tranché par** : humain (libellé et retour : décidés seuls).
