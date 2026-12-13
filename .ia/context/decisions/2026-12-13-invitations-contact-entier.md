# `2026-12-13` — « Invitations en attente » : le contact en entier, sans pastille de statut

- **Type** : décision
- **Question posée** : « donc liste des invitations en attente cards enlever la pastille statut, afficher email ou
  telephone » (humain, chat du 2026-12-13), après la suppression des invitations qui n'attendent plus de réponse
  (décision 2026-12-13-invitations-supprimees).
- **Décision** : sur une carte d'« Invitations en attente » (les invitations envoyées par un partenaire), plus de
  pastille « En attente » (elles le sont toutes) ; le contact s'affiche en entier, l'e-mail ou le téléphone au format
  international, comme les coordonnées des membres (décision 2026-12-13-membre-coordonnees-entieres) ; dessous, la date
  d'expiration. Le panneau d'une invitation montre aussi le contact en entier.
- **Décidé seul** : `PartnerInvitation::statusTag()` et `maskedContact()` retirés (plus utilisés), remplacés par
  `displayContact()`.
- **Portée** : serveur — `PartnerInvitation`, `PartnerInvitationsListing`, `PartnerInvitationForm`, test. Aucun
  changement d'app.
- **Tranché par** : humain.
