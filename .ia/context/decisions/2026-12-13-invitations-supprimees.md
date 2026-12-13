# `2026-12-13` — Une invitation de partenaire est supprimée dès qu'elle n'attend plus de réponse

- **Type** : décision
- **Question posée** : « à quoi servent les statuts dans les invitations vu que l'invitation ne semble plus être
  affichée nulle part une fois qu'elle est acceptée ou refusée ? », puis « et si on supprimait une invitation une fois
  acceptée, refusée, expirée ou annulée ? » ; entre un délai de 30 jours (recommandé) et la suppression immédiate,
  l'humain a choisi : « suppression immédiate » (chat du 2026-12-13).
- **Décision** :
  - acceptée, refusée ou annulée : l'invitation est supprimée aussitôt ; la réponse reste dans le fil du partenaire
    (« Nouveau membre », « Invitation refusée ») ;
  - expirée : supprimée par `model:prune`, lancé chaque heure (avec les fichiers de formulaire inutilisés) ; il purge
    aussi les invitations répondues gardées avant cette décision.
- **Conséquences acceptées** : plus d'historique de qui a invité qui ; un ancien lien (e-mail, SMS) ou une seconde
  réponse mène à « introuvable » (404) au lieu de « Cette invitation n'attend plus de réponse » ; le contact (e-mail,
  téléphone) d'une personne sans compte n'est plus gardé.
- **Décidé seul** : le statut et ses valeurs restent (aucune suppression de colonne) ; une invitation n'est plus
  enregistrée qu'« en attente ».
- **Portée** : serveur — `PartnerInvitation` (`MassPrunable`), `PartnerInvitationService::answer`/`cancel`,
  `routes/console.php`, tests. Aucun changement d'app.
- **Tranché par** : humain.
