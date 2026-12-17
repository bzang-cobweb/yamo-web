# `2026-12-17` — Page d'un partenaire : « 3 membres · 1 en attente »

- **Type** : décision
- **Question posée** : « page partenaire lien membres 2eme ligne x membres . x en attente » (humain, chat du 2026-12-17).
- **Décision** : sur la page d'un partenaire, la deuxième ligne de « Membres » dit le nombre de membres puis, pour un
  administrateur et s'il y en a, ses invitations ouvertes : « 3 membres · 1 en attente » ; sinon « 3 membres ». Un simple
  membre ne voit que le nombre de membres (il ne voit pas les invitations).
- **Mécanisme** : `PartnerSpaceMenu::page()` ; texte `partner::partner.invitation.pending_short` (fr, en, de).
- **Portée** : serveur seulement ; test `PartnerInvitationTest`.
- **Tranché par** : humain.
