# `2026-12-14` — Une commande, chaque jour, supprime les invitations expirées

Remplace (en partie) : 2026-12-13-invitations-supprimees.md (la purge par `model:prune`, chaque heure)

- **Type** : décision
- **Question posée** : « faire une commande qui supprime les invitations en attente expirées et l'exécuter chaque jour »
  (humain, chat du 2026-12-14).
- **Décision** : `php artisan partner:purge-invitations` supprime les invitations de partenaire expirées (et celles d'un
  autre statut gardées avant la décision 2026-12-13-invitations-supprimees) et dit combien ; elle tourne chaque nuit à
  00:20. Les invitations acceptées, refusées ou annulées restent supprimées aussitôt.
- **Décidé seul** : l'heure, 00:20, après les autres tâches de minuit ; `PartnerInvitation` n'est plus purgée par
  `model:prune` (trait `MassPrunable` retiré).
- **Portée** : serveur — `PurgeExpiredInvitationsCommand`, `PartnerServiceProvider`, `routes/console.php`,
  `PartnerInvitation`, texte `invitation.purged` (fr, en, de), test.
- **Tranché par** : humain.
