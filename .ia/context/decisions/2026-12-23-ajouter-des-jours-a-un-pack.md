# `2026-12-23` — L'équipe peut ajouter des jours à un pack, sans achat

- **Type** : décision
- **Question posée** : « points restants suspension et pack ? » (humain, chat du 2026-12-23) ; contrat
  `specs/2026-12-23-ajouter-des-jours-a-un-pack.md`, validé le même jour.
- **Décision** : au back-office, de 1 à 365 jours ajoutés à un pack, avec un motif interne obligatoire. En cours ou en pause, sa fin
  est repoussée ; terminé, il repart le jour même. Le membre est toujours prévenu ; un compte suspendu, dans le fil seulement.
  Des jours ajoutés ne se retirent pas, et rien n'est rendu d'office à la restauration d'un compte supprimé.
- **Motif** : la fin d'un pack ne bougeait que par un paiement ou une suspension ; aucune erreur ni perte ne se réparait.
- **Portée** : serveur seulement ; tous les types de packs.
- **Corollaires** : la fin d'un pack peut dépasser celle de son dernier achat ; aucun abonnement n'est créé.
- **Tranché par** : humain.
