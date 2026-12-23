# Contrat — Les packs d'un compte suspendu, et lui dire ce que deviennent ses réservations

- **Demande** : « que faire des packs ? », puis « oui, écris le contrat avec la phrase sur les réservations » ; revu : « est-ce
  que le plus simple n'est pas d'arrêter un pack en cas de suspension ? on a les packs qui ont aussi commencé pendant la
  suspension » (humain, chat du 2026-12-22).
- **Validation** : première version validée le 2026-12-22 (« Valider le contrat ») ; cette version, avec la pause, le même jour
  (« oui, mets à jour le contrat et construis-le »).
- **Complète** `2026-12-22-suspension-et-reservations.md`, dont il remplace le point 4 (« Son alerte et son fil
  d'aujourd'hui, rien de plus »).

## Ce que j'ai compris

### 1. Aucun pack ne court pendant une suspension

Un pack s'arrête à la suspension et reprend à la réactivation, avec les jours qui lui restaient. C'est automatique :
l'équipe n'a rien à choisir. Cela vaut pour les packs d'annonces et de mise en avant du membre.

| Pack | Pendant la suspension | À la réactivation |
|---|---|---|
| Actif | en pause | reprend avec ses jours restants |
| Prolongé pendant (paiement validé) | en pause, allongé de la durée payée | reprend avec ses jours restants et la durée payée |
| Acheté, ou repris après sa fin, pendant (paiement validé) | en pause dès le départ | commence ce jour-là, avec sa durée entière |
| Terminé avant la suspension | rien | rien |
| En attente de paiement | rien | rien |
| Abonnement ou mise en avant d'un partenaire | continue : le partenaire reste visible | rien |

- **Les achats passés ne changent pas** : l'historique garde les périodes payées ; seule la fin du pack bouge.
- **Au back-office**, un pack en pause est dit « En pause », au lieu d'une date de fin.

### 2. Ce que lit le membre

À la fin de son fil et de son e-mail (ou SMS), selon son cas :

- **suspendu** : « Vos réservations pas commencées sont annulées. », « Un séjour déjà commencé continue : l'autre membre a votre
  téléphone. » Rien sur ses packs, puisque la suspension peut être définitive (humain, 2026-12-22) ;
- **réactivé** : « Vos packs reprennent là où ils s'étaient arrêtés. » ;
- **paiement validé pendant la suspension** : « Paiement reçu pour « Pack 5 offres ». », sans date de fin ni un mot de plus.

### 3. Dans les conditions d'utilisation

- **Section 11, « Publications payantes »** : « Une publication payante est mise en pause pendant la suspension de votre compte.
  Si votre compte est réactivé, elle reprend avec les jours qui lui restaient. »
- **Section 13, « Suspension et suppression »** : « Si votre compte est suspendu, vos réservations pas commencées sont
  annulées ; un séjour déjà commencé continue. »

## Ce qui ne change pas

- Compte supprimé : aucun remboursement automatique ; l'équipe décide au cas par cas, hors de l'app.
- Annonce désactivée seule : elle sort de son pack, comme aujourd'hui, et le pack continue.
- Aucune nouvelle version de l'app.

## Critères de succès

- Un pack à qui il restait 5 jours en a 5 à la réactivation, quelle que soit la durée de la suspension.
- Un pack payé pendant la suspension garde toute sa durée.
- L'abonnement d'un partenaire, un pack terminé avant et un pack en attente de paiement ne bougent jamais.
- Suspendre deux fois un compte déjà suspendu ne fait perdre aucun jour.
- Un membre suspendu lit seulement les phrases qui le concernent.

## Ce que cette version remplace

La case « Rendre les jours de suspension à ses packs », décochée, à « Réactiver » : les jours étaient perdus sauf choix de
l'équipe. Conséquence acceptée : un fraudeur réactivé retrouve aussi ses jours payés ; pour un cas grave, l'équipe supprime
le compte.

## Ce que j'ai décidé seul

- **Pack prolongé pendant la suspension alors que sa date de fin était passée** : il s'allonge, au lieu de repartir à zéro et
  de perdre ses jours restants.
- **Suspendre un compte déjà suspendu** garde la première date : ses packs sont en pause depuis.
- **L'alerte d'un paiement validé pendant la suspension** dit seulement que le paiement est reçu : sa date de fin serait fausse.
- **La confirmation de « Réactiver »** ajoute : « Ses packs reprendront là où ils s'étaient arrêtés. »
- **Le SMS de la suspension** est coupé à 400 caractères au lieu de 140 : ces phrases sont à la fin.

## Ce qui a été fait

`SubscriptionPack::pausedSince`, `SuspendedPackTime` (contrat `SuspendedTime` d'Auth) ; textes du fil et des alertes ; « En pause »
dans les abonnements et les annonces du back-office ; conditions, sections 11 et 13 ; fr, en, de ;
`docs/blocage-et-suspension.md`, `docs/reservations-compte-suspendu.md`. Tests `SuspendedPackTimeTest`,
`OfferMeasureApiTest`. Essayé sur la base locale MariaDB, dans une transaction annulée.

## Ce que je n'ai pas vérifié

- Le rendu au back-office et dans l'app.

## Ce qui reste en suspens

- Relecture des conditions par un juriste.
- ~~Une visite prévue le jour même est gardée, et le texte dit alors « un séjour ».~~ Corrigé le 2026-12-23.
