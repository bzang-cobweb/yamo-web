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

- **10** : « Annulées » = annulées, refusées, expirées ; le filtre « Statut » suit la période (sinon « Refusée » sous
  « À venir » menait à une liste vide).
- **5** : l'échéance en seconde pastille rouge en tête de page, la même que sur la carte.
- **4** : une ligne sous l'en-tête (pas un bloc), mêmes données que la page de membre.
- **2** : l'échéance est **fixée à l'envoi** (colonne `answer_due_at`) plutôt que calculée : rien n'expire d'un coup
  dans les données existantes, un changement de réglage ne touche pas les réservations déjà envoyées. 48 h par défaut,
  rappel une fois à 12 h, `booking:expire` chaque heure. Le client n'est pas prévenu de l'expiration (comme avant).
- **1** : pas d'écran nouveau : une période « À répondre » en premier dans « Réservations reçues » (ouverte dessus s'il y
  en a) et un résumé du jour en sous-titre.
- **9** : en aide sous le champ, sans calcul en direct (l'app ne sait pas recalculer un texte servi : il faudrait la
  changer).
- **7** : un attribut du domaine (pas de migration), privé, retiré de la fiche ; bloc « Arrivée » une fois acceptée.
- **6 et 8** : des liens signés de 30 jours ouverts dans le navigateur (l'app ouvre déjà tout lien `https`) ; le reçu
  est une page imprimable, pas un PDF (pas de dépendance la nuit).

## Ce qui a été fait

| # | Commit | Décision |
|---|---|---|
| 10 | `6ebfdf3e` | `2026-12-10-periode-annulees` |
| 5 | `1fff0251` | `2026-12-10-compte-a-rebours` |
| 4 | `efe63626`, `0f6c760b` | `2026-12-10-repondre-profil-client` |
| 2 | `428eea67` | `2026-12-10-delai-de-reponse` |
| 1 | `ba59ed35` | `2026-12-10-vue-aujourd-hui-hote` |
| 9 | `51a4cfa2` | `2026-12-10-prix-des-reserver` |
| 7 | `b14b7ce5` | `2026-12-10-instructions-d-arrivee` |
| 6, 8 | `bf373d4a` | `2026-12-10-calendrier-et-recu` |

Suite web : 1243 tests verts. Trois vérifications indépendantes (`bza-dev:qa-check`) : `.ia/runs/nuit-2026-12-10/qa-*.md`.

## Ce que je n'ai pas vérifié

- Le rendu dans l'app (simulateur non utilisé la nuit) : trois boutons de période, quatre pour l'hôte, la seconde
  pastille en tête de page, les aides de prix sous les dates, l'ouverture d'un lien `https` depuis la page.
- L'ajout réel du `.ics` au calendrier de l'iPhone et l'impression du reçu sur téléphone.
- L'envoi réel du rappel de réponse (e-mail, SMS, push).
- Le back-office Filament (champ « Délai de réponse », champ « Instructions d'arrivée ») : pas ouvert.

## Ce qui reste en suspens

- Prévenir le client quand sa réservation expire faute de réponse ?
- Un vrai PDF pour le reçu (demande une dépendance).
- Un total calculé en direct dans « Réserver » (demande un changement de l'app).
- Rappeler les instructions d'arrivée dans l'e-mail de la veille.
