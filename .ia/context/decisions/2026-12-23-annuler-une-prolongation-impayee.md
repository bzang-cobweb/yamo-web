# `2026-12-23` — Le membre annule sa prolongation impayée

- **Type** : décision
- **Question posée** : une prolongation en attente de paiement bloque « Prolonger », et seule l'équipe pouvait débloquer en refusant.
- **Réponse de l'humain** : « on ne peut annuler qu'une demande en attente », puis « Valider le contrat » (chat du 2026-12-23).
- **Ce qui est retenu** :
  - « Annuler la prolongation », lien rouge des pages du pack, des mises en avant et de l'abonnement d'un partenaire ; qui gère le pack.
  - Seulement une demande en attente, d'un pack déjà validé une fois ; un premier pack jamais payé se supprime.
  - Statut « Annulé », gardé au back-office ; le pack ne change pas ; une étape dans le fil, sans e-mail ni SMS.
  - Une demande annulée ne se valide plus : si le membre avait payé, l'équipe ajoute des jours.
  - Rien n'est annulé d'office.
- **Motif** : le membre peut changer d'avis ou de formule sans attendre l'équipe.
- **Portée** : tous les types de packs ; contrat `specs/2026-12-23-annuler-une-prolongation-impayee.md`.
- **Corollaires** : `latestSubscription()` ignore les demandes annulées ; tout écran qui montre « le dernier abonnement » l'utilise.
- **Tranché par** : humain.
