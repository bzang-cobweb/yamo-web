# Nuit du 2026-12-10 — yamo (web)
Branche : nuit/2026-12-10 (depuis main@a5b1aec0)
État : en cours

## Ce qui attend votre attention

- **Délai de réponse (point 2)** : 48 h par défaut, réglable au back-office (« Délai de réponse à une réservation »). Les
  réservations déjà en base n'ont pas d'échéance (rien n'expire d'un coup). Le client n'est **pas** prévenu quand sa
  réservation expire faute de réponse : à trancher. Après `booking:reset`, les demandes de démo ont une échéance à venir.
- Deux migrations additives ajoutées et **appliquées en local** (`settings.answer_hours`, `bookings.answer_due_at` et
  `answer_reminded_at`).

## Fait

- Ouverture : contrat `specs/2026-12-10-reservations-ameliorations.md`.
- **10 « Annulées »** — fait (`6ebfdf3e`). Trois périodes ; annulées, refusées et expirées à part ; le filtre « Statut »
  ne propose que ceux de la période. Suite web : 1233 tests verts.
- **5 Compte à rebours** — fait (`1fff0251`). L'échéance d'une réservation acceptée aussi en tête de sa page.
- **4 Le client avant de répondre** — fait (`efe63626`). Une ligne sur le client dans « Accepter » et « Refuser ».
- QA indépendante des points 10, 5, 4 : **GO** (`qa-1-points-10-5-4.md`) ; ses deux réserves mineures (tests de la
  note / « Identifié », test de la liste « Avis » d'une offre) sont reprises plus bas.
- **2 Délai de réponse** — fait (`428eea67`). Réglage (48 h par défaut), échéance fixée à l'envoi, temps restant en
  orange (carte, page), expiration sans réponse, rappel à 12 h ; `booking:expire` chaque heure. Suite : 1238 verts.

## Reste à faire

- Points 1, 9, 7, 6, 8 (voir le contrat).

## Décidé seul

- `storage/junit.xml` (rapport des tests, régénéré à chaque passage, jamais commité) n'est pas compté comme du travail
  non commité : la nuit a été ouverte malgré lui.

## Défauts trouvés

- `.ia/context/project.md` : les numéros de ligne cités pour `composer.lock` ont bougé (Laravel v13.42.0 est à la ligne
  2625, Filament v5.11.3 à la ligne 1452) ; les versions, elles, sont justes.
