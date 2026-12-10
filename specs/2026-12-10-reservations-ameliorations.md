# 2026-12-10 — Améliorations de « Mes réservations » et « Réservations reçues »

Validation : non — exécuté en mode nuit le 2026-12-10 (la liste des points a été choisie par l'humain dans le chat : « fais
tous les points exceptés le 3 et le 11 et passe en mode nuit »).

## Ce que j'ai compris

Neuf améliorations, inspirées d'Airbnb, Booking et Vrbo, toutes servies par le serveur (règle serveur-d'abord) :

| # | Amélioration | Lecture retenue |
|---|---|---|
| 10 | « Annulées » à part | Troisième bouton de période : « À venir » · « Passées » · « Annulées ». « Annulées » = annulées, refusées, expirées ; elles sortent des deux autres. |
| 5 | Compte à rebours | L'échéance d'une réservation acceptée (« Dans 5 jours », « Demain », « Aujourd'hui », « En cours ») aussi en tête de la page de la réservation, pas seulement sur la carte. |
| 4 | Le client avant de répondre | Dans « Accepter » et « Refuser », sous l'en-tête : sa note comme voyageur, « Identifié », « Membre depuis … », son nombre de séjours. |
| 2 | Délai de réponse | Une demande en attente expire au plus tôt de : sa date passée (comme aujourd'hui) ou N heures après son envoi (réglage du back-office, 48 h par défaut). Le délai restant est dit à l'hôte (carte, page) ; un rappel lui part quand il reste peu de temps. |
| 1 | Vue « Aujourd'hui » de l'hôte | « Réservations reçues » s'ouvre sur « À répondre » s'il y en a ; un résumé du jour (arrivées, départs, en cours) sous le titre de la liste. |
| 9 | Prix détaillé dès « Réserver » | Le détail du prix (prix à l'unité, caution, avance, total à l'entrée pour une location au mois) en note du formulaire, avant l'envoi. |
| 7 | Instructions d'arrivée | Un champ facultatif de l'offre ; montré au client sur la page de la réservation une fois acceptée. |
| 6 | Ajouter au calendrier | Un fichier `.ics` (lien signé) depuis la page d'une réservation acceptée. |
| 8 | Reçu | Une page de reçu imprimable (lien signé) depuis la page de la réservation. |

Hors périmètre : 3 (réponses rapides), 11 (modifier une réservation acceptée).

## Critères de succès (état observable)

- Chaque point est servi par l'API et vérifié par un test de fonctionnalité ; la suite web complète passe.
- Aucune dépendance ajoutée ; migrations additives et réversibles seulement.
- Chaque point a sa décision au registre ; un commit par point sur la branche `nuit/2026-12-10`, rien de poussé.
- Le bilan dit ce qui est fini, ce qui ne l'est pas et ce qui attend l'humain.

## Ce que j'ai décidé seul

(complété au fil de la nuit)

## Ce qui a été fait

(complété au fil de la nuit)

## Ce que je n'ai pas vérifié

(complété au fil de la nuit)

## Ce qui reste en suspens

(complété au fil de la nuit)
