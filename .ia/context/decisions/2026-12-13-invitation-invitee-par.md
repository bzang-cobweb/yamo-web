# `2026-12-13` — Une invitation en attente dit qui l'a envoyée

- **Type** : décision
- **Question posée** : « est-ce que les invitations en attente sont vues par tous les administrateurs ? » (oui), « est-ce
  une bonne idée ? » (oui : pas de doublon, on corrige sans attendre, cohérent avec la gestion des membres), puis
  « oui ajouter » pour « Invitée par … » (humain, chat du 2026-12-14).
- **Décision** : tous les administrateurs d'un partenaire continuent de voir et de pouvoir annuler toutes ses
  invitations en attente ; sur chaque carte, sous le contact, « Invitée par Awa Ngono » (« Prénom Nom », comme entre
  membres d'un partenaire), puis la date d'expiration. Compte de l'inviteur supprimé : la ligne disparaît.
- **Portée** : serveur — `PartnerInvitation::inviter()`, `PartnerInvitationsListing`, texte `invitation.invited_by` (fr,
  en, de), test. Aucun changement d'app.
- **Tranché par** : humain.
