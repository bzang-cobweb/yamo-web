# `2026-12-17` — « Invitations en attente » en panneau depuis « Membres »

- **Type** : décision
- **Question posée** : « page invitations en attente l'ouvrir en panel » (humain, chat du 2026-12-17) ; le lien sous la
  recherche n'ouvrait une liste qu'en page : choix « Modifier l'app ».
- **Décision** : sur « Membres » d'un partenaire, le lien « Invitations en attente » sous la recherche ouvre leur liste
  dans un panneau par-dessus, comme les listes du menu ⋮ ; à sa fermeture, « Membres » est relu.
- **Mécanisme** : règle générale — `top_link` peut porter `opens_in: sheet` avec `list` et `filter` ; l'app ouvre alors la
  liste dans son panneau (`ListSheet`, comme `header_actions`), sinon comme avant. Serveur : `Listing::topLinkFor()`
  (doc), `PartnerMembersListing::topLinkFor()`. App : `ProfileListScreen`, type `top_link`. Changement d'app accepté,
  dans la nouvelle version déjà nécessaire.
- **Portée** : serveur et app ; tests `PartnerInvitationTest`, app `ProfileListScreen.test`.
- **Tranché par** : humain.
