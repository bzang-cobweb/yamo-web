# Contrat — Les packs d'un compte suspendu, et lui dire ce que deviennent ses réservations

- **Demande** : « que faire des packs ? », puis « oui, écris le contrat avec la phrase sur les réservations » (humain, chat
  du 2026-12-22).
- **Validation** : validé par l'humain le 2026-12-22 (« Valider le contrat »).
- **Complète** `2026-12-22-suspension-et-reservations.md`, dont il remplace le point 4 (« Son alerte et son fil
  d'aujourd'hui, rien de plus »).

## Ce que j'ai compris

### 1. Pendant la suspension, les packs courent

Un pack a une date de fin ; la suspension ne l'arrête pas et ne donne droit à aucun remboursement. Cela vaut pour les packs
d'annonces et de mise en avant du membre.

### 2. À la réactivation, l'équipe peut rendre les jours perdus

« Réactiver » a une case **« Rendre les jours de suspension à ses packs »**, décochée, avec l'aide : « 2 packs seront
prolongés de 20 jours. » Elle n'apparaît que s'il y a des jours à rendre.

| Pack | Case cochée |
|---|---|
| Actif au début de la suspension, encore actif | sa fin est repoussée du nombre de jours de suspension |
| Actif au début, terminé pendant | il redevient actif, pour les jours qui lui restaient |
| Commencé pendant la suspension (paiement validé entre-temps) | prolongé des jours écoulés depuis son début |
| Terminé avant la suspension | rien |
| En attente de paiement | rien : il ne démarre qu'à la validation du paiement |
| Abonnement d'un partenaire | rien : le partenaire reste visible, et ses autres administrateurs s'en servent |

- **Jours comptés** : de la date de suspension à celle de la réactivation. Le même jour : aucun, pas de case.
- **Les achats passés ne changent pas** : l'historique garde les périodes payées ; seule la fin du pack bouge.
- **Le membre** le lit dans son fil « Compte réactivé », et dans l'alerte : « Votre compte est de nouveau actif. Vos packs
  sont prolongés de 20 jours. Merci de respecter les règles de Stay. » Case décochée : le texte d'aujourd'hui.

### 3. Dire au membre suspendu ce que deviennent ses réservations

Ajouté à la fin du message de son fil « Compte suspendu » et de l'e-mail (ou du SMS), selon son cas :

- des réservations annulées : « Vos réservations pas commencées sont annulées. » ;
- un séjour en cours : « Un séjour déjà commencé continue : l'autre membre a votre téléphone. » ;
- aucune des deux : rien de plus.

Le fil ne se lit qu'au retour ; l'e-mail est donc ce qui le prévient à temps.

### 4. Dans les conditions d'utilisation

- **Section 11, « Publications payantes »** : « Une publication payante continue de courir pendant la suspension de votre
  compte et n'est pas remboursée, sauf si la loi applicable en dispose autrement. Si la suspension était une erreur, :app
  vous rend les jours perdus. »
- **Section 13, « Suspension et suppression »** : « Si votre compte est suspendu, vos réservations pas commencées sont
  annulées ; un séjour déjà commencé continue. »

À faire relire par un juriste, avec le reste.

## Ce qui ne change pas

- Compte supprimé : aucun remboursement automatique ; l'équipe décide au cas par cas, hors de l'app.
- Annonce désactivée seule : elle sort de son pack, comme aujourd'hui, et le pack continue.
- Aucune nouvelle version de l'app.

## Découpage prévu

1. Rendre les jours : fourni à Auth par le module Subscription, par un contrat comme `MemberModeration` (Auth ne connaît pas
   les packs) ; la case de « Réactiver » et son aide ; la ligne du fil et l'alerte.
2. La phrase sur les réservations, dans le fil et l'alerte de suspension.
3. Conditions d'utilisation, textes en français, anglais et allemand.
4. Tests, essai sur la base locale MariaDB, documentation (`docs/blocage-et-suspension.md`,
   `docs/reservations-compte-suspendu.md`), dont « Tout revient comme avant », qui n'est plus vrai.

## Critères de succès

- Suspendu 20 jours puis réactivé, case cochée : un pack qui finissait dans 5 jours au début de la suspension finit dans 5
  jours à partir de la réactivation, et ses annonces sont de nouveau en ligne.
- Case décochée : aucune date ne change.
- L'abonnement d'un partenaire et un pack en attente de paiement ne bougent jamais.
- Un membre suspendu avec une réservation à venir et un séjour en cours reçoit les deux phrases ; sans réservation, aucune.
- L'autre membre ne reçoit toujours aucun mot sur la suspension.

## Points confirmés à la validation

1. La case est **décochée** par défaut : l'équipe rend les jours seulement quand elle le décide.
2. L'abonnement d'un partenaire n'est jamais prolongé, même si le membre suspendu en est le seul administrateur.

## Ce que j'ai décidé seul

- **Packs qui n'ont pas perdu le même nombre de jours** (l'un a commencé pendant la suspension) : « de 20 jours au plus ».
- **Le SMS de la suspension** n'est plus coupé à 140 caractères mais à 400 : la phrase sur les réservations est à la fin.
- **La mise en avant d'un partenaire** ne bouge pas non plus, comme son abonnement : il est resté visible.

## Ce qui a été fait

`SuspendedTime` (Auth), fourni par `SuspendedPackTime` (Subscription) ; case de « Réactiver » ; textes du fil et de l'alerte
à la suspension et à la réactivation ; conditions, sections 11 et 13 ; fr, en, de ; `docs/blocage-et-suspension.md` et
`docs/reservations-compte-suspendu.md`. Tests `SuspendedPackTimeTest`, `OfferMeasureApiTest`. Essayé sur la base locale
MariaDB, dans une transaction annulée.

## Ce que je n'ai pas vérifié

- La case au back-office et les textes à l'écran.

## Ce qui reste en suspens

- Relecture des conditions par un juriste.
- Une visite prévue le jour même est gardée, et le texte dit alors « un séjour ».
