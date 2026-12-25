# 2026-12-25 — Annuler jusqu'à la veille de l'arrivée, client ou annonceur, et le dire quand c'est tardif

Validation : oui, par l'humain le 2026-12-25 (« Valider le contrat »).

Demande (chat du 2026-12-25) : « aujourd'hui l'annulation se fait au plus tard 48h avant, ne faut-il pas laisser cette gestion au niveau
de l'annonce ? », « que font les autres app? », « est-ce important la règle sur l'annulation vu qu'on paye pas avant ? », puis « Préparer
le contrat », sur la proposition de ne plus bloquer l'annulation et de signaler celles qui sont tardives. Ensuite : « jusqu'à la veille »,
« Dans les autres app l'annonceur peut annuler une réservation ? », puis « L'ajouter ».

Remplace `2026-12-11-regle-d-annulation-par-offre.md`, et dans `2026-12-02-annulation-48-heures.md` le blocage ; le réglage du
back-office reste, avec un autre sens. Change la note de `2026-12-10-reservation-regle-annulation.md`.

## Ce qui se passe aujourd'hui

- Une réservation acceptée ne s'annule plus à moins de 48 heures de l'arrivée, ou du délai choisi pour l'annonce (24 heures, 5 jours,
  14 jours). Le bouton « Annuler » disparaît.
- Stay n'encaisse rien : ce blocage ne retient aucun argent. Le client qui ne vient plus ne peut que l'écrire dans le fil, et les dates
  restent prises.
- L'annonceur ne peut pas annuler une réservation acceptée. Si le logement n'est plus disponible, il l'écrit dans le fil ; la réservation
  reste « Acceptée » et le client peut se déplacer pour rien.
- La règle d'une annonce se lit au moment d'annuler : la durcir vaut aussi pour les réservations déjà acceptées.
- Aucune annonce en local n'a choisi de règle.

## Ce que je propose

### 1. Le client peut annuler jusqu'à la veille de l'arrivée

| Réservation | Le client peut annuler | Dite tardive |
|---|---|---|
| en attente | oui, comme aujourd'hui | non |
| acceptée, plus de 48 heures avant | oui, comme aujourd'hui | non |
| acceptée, moins de 48 heures avant, jusqu'à la veille comprise | **oui** (bloqué aujourd'hui) | **oui** |
| acceptée, le jour de l'arrivée ou après | non, comme aujourd'hui | |
| terminée, refusée, expirée ou déjà annulée | non | |

- Le délai se compte, comme aujourd'hui, avant le début du jour d'arrivée ou de visite.
- Une visite suit la même règle.
- Le jour de l'arrivée, la réservation est commencée, comme partout ailleurs dans Stay : le client écrit dans le fil, ou appelle.
- Réservée à moins de 48 heures de l'arrivée, elle s'annule aussi ; une fois acceptée, son annulation est tardive : l'annonceur l'attend
  déjà.
- Les dates se libèrent tout de suite, comme pour toute annulation. Les demandes refusées entre-temps ne reviennent pas.

### 2. Ce que voit le client

- Dans « Réserver » et « Modifier » : « Vous pourrez l'annuler jusqu'à la veille de l'arrivée. À moins de 48 heures, l'annulation sera signalée
  comme tardive. »
- Dans le panneau « Annuler », quand c'est tardif : « L'arrivée est dans moins de 48 heures : l'annonceur verra que l'annulation est
  tardive. »
- Le message à l'annonceur est déjà obligatoire pour toute annulation ; il le reste.

### 3. Ce que voit l'annonceur

- L'e-mail et le SMS commencent par « Annulation tardive » : le mot doit rester lisible dans un SMS coupé.
- L'étape du fil dit « Annulation tardive » au lieu de « Annulée », pour les deux membres.
- La page de la réservation, et sa fiche au back-office, le disent aussi. Le statut reste « Annulée » : ni les filtres ni les cartes ne
  changent.
- Une annulation par Stay (suspension, annonce désactivée, compte supprimé) n'est jamais tardive.

### 4. L'annonceur peut annuler une réservation acceptée

- **Quand** : acceptée, jusqu'à la veille de l'arrivée ou de la visite, comme le client. En attente, il la refuse, comme aujourd'hui.
- **Où** : le bouton « Annuler » de la page de la réservation, dans un panneau comme celui du client. Le motif est obligatoire.
- **Le panneau prévient** : c'est sans retour ; ses dates seront de nouveau libres, à bloquer dans le calendrier si le logement n'est pas
  disponible ; à moins de 48 heures, le client verra que
  l'annulation est tardive.
- **Le client** reçoit un e-mail et un SMS, selon ses réglages, qui commencent par « Ne versez rien. » : « Ne versez rien. Paul a annulé
  votre réservation « … » (…). », le mot « tardive » s'il y a lieu, puis le motif. Le fil et la page disent « Annulée par l'annonceur ».
- **Les dates se libèrent tout de suite**, comme quand le client annule (« Libérer les dates », l'humain, 2026-12-25). Si le logement n'est
  pas disponible, l'annonceur bloque ses jours lui-même dans le calendrier.
- **Supprimer ou archiver** : une fois toutes ses réservations acceptées annulées, l'annonceur peut retirer l'annonce. Le refus actuel le
  lui dit : « … ou annulez-la d'abord ».
- **Pas de pénalité** : Stay n'encaisse rien. Le client peut signaler l'annonce, et l'équipe voit au back-office qui a annulé, le motif et
  si c'était tardif.

### 5. Un seul délai, au back-office

- « Délai d'annulation d'une réservation » (Application, onglet « Réservations ») devient « Délai d'une annulation tardive » : en heures,
  vide = 48, 0 = aucune annulation n'est tardive. La valeur déjà réglée est gardée.
- « Tardive » est écrit dans la réservation au moment où elle est annulée : changer le délai ensuite ne change pas les anciennes.

### 6. La règle par annonce disparaît

- Le champ « Règle d'annulation » est retiré du formulaire de l'app, de celui du back-office et de la page de l'annonce.
- Une valeur déjà enregistrée n'est plus lue ; elle n'est pas effacée par la migration.

### 7. Conditions d'utilisation

Une phrase, dans la section sur le rôle de Stay : « Le client et l'annonceur peuvent annuler une réservation acceptée jusqu'à la
veille de l'arrivée. L'autre membre est prévenu, et informé si l'annulation est tardive. » Sans nombre d'heures, puisqu'il est réglable. À relire avec le reste par le juriste.

## Ce qui ne change pas

- Les annulations par Stay, et la règle « commencée = le jour de l'arrivée » qu'elles suivent.
- Supprimer ou archiver une annonce : toujours impossible tant qu'une réservation est acceptée et pas terminée.
- Les avis : une réservation annulée n'en permet pas.

## Hors du contrat

- Montrer à l'annonceur le nombre d'annulations tardives d'un client, ou l'inverse, et en limiter le nombre. L'information est gardée : ce sera possible
  plus tard.
- Aider le client à trouver un autre logement après une annulation.

## À valider

1. **Jusqu'à la veille** : choisi par l'humain (« jusqu'à la veille », 2026-12-25).
2. **L'annonceur peut annuler aussi** : choisi par l'humain (« L'ajouter », 2026-12-25), et les dates se
   libèrent.
3. **Retirer la règle par annonce** (recommandé), plutôt que d'en faire un délai « tardif » propre à chaque annonce.

Sans autre précision, « Valider le contrat » retient la recommandation du point 3.

## Découpage

1. Migration additive : `bookings.cancelled_late`, faux par défaut (aucune annulation passée n'a pu être tardive), et
   `bookings.cancellation_reason`, qui a annulé et pourquoi, vide pour les anciennes.
2. La règle dans `Booking` et `BookingPolicy` ; l'écriture au seul endroit qui annule, `BookingService::markCancelled` (skill
   `une-seule-fois`), avec le même évènement `BookingCancelled` et une raison de plus, `host`.
3. Notes des formulaires, messages, fil, page de la réservation, back-office ; français, anglais, allemand.
4. Retrait de la règle par annonce ; réglage renommé.
5. Conditions, documentation, décisions, tests.

Serveur seulement : pas de nouvelle version de l'app. Si un point l'exige, il est présenté avant d'être construit.

## Critères de succès

- Le client annule une réservation acceptée jusqu'à la fin de la veille de l'arrivée, plus le jour même ; une demande en attente comme avant.
- Une annulation à moins du délai est dite tardive à l'annonceur dans l'e-mail, le SMS, le fil et la page ; à plus du délai, nulle part.
- L'annonceur annule une réservation acceptée jusqu'à la veille, avec un motif ; jamais celle d'un autre, ni une commencée.
- Le client lit « Ne versez rien. » en premier, dans l'e-mail comme dans le SMS, et le motif.
- Une demande en attente annulée, ou une annulation par Stay, n'est jamais dite tardive.
- Changer le délai ne change pas une annulation déjà faite.
- Les dates annulées, par le client ou par l'annonceur, se réservent de nouveau tout de suite.
- « Règle d'annulation » n'apparaît plus nulle part, et une annonce qui en avait une s'affiche et s'enregistre sans erreur.
- Les tests des modules touchés passent, un essai sur MariaDB, annulé ensuite, le confirme, et les écrans sont vus dans l'app et au
  back-office.

## Amendement du 2026-12-25

L'humain : « enlever le statut annulation tardive mettre juste annuler par le client/l'annonceur ». Le fil et la page disent « Annulée par le
client » ou « Annulée par l'annonceur », sans « tardive ». L'e-mail, le SMS, les notes des formulaires et le back-office ne changent pas.

Puis : « dans le fil mettre d'abord réservation de séjour/visite annulée puis une seconde ligne pour le motif », « garder le statut
simplement annulée ». Dans le fil, la pastille redevient « Annulée » ; la page a gardé « Annulée par… » dans un bloc,
ensuite retiré (« enlever le bloc annulation ») : elle ne dit plus que « Annulée ».

## Ce que j'ai décidé seul

- « Annuler » n'est pas ajouté aux cartes du calendrier de l'annonceur, qui gardent leurs pastilles ; il est sur la page de la réservation.
- « Ne versez rien avant d'être sur place » n'apparaît pas dans le panneau de l'annonceur : cette consigne est pour le client.
- Dans le SMS au client, le motif est coupé à 100 caractères ; il est en entier dans l'e-mail et le fil.
- Le texte qui empêche de supprimer une annonce dit : « Pas encore commencée, la réservation peut d'abord être annulée depuis sa page. »,
  car « ou annulez-la d'abord » serait faux pour un séjour en cours.

## Ce qui a été fait

- Les sept points du contrat, en français, anglais et allemand ; côté serveur seulement.
- Documentation `docs/reservations-annulation.md` ; décision `2026-12-25-annulation-jusqu-a-la-veille.md`.
- Essai sur MariaDB, annulé ensuite : client et annonceur, tardif et non tardif, et le jour même refusé.
- Vu dans l'app : les deux panneaux, les deux annulations tardives, la page et le fil. Vu au back-office : la page d'une réservation.
  E-mails lus en local. Données d'essai retirées.

## Ce que je n'ai pas vérifié

- L'envoi d'un vrai SMS : seul son texte est lu.
- L'onglet « Réservations » des réglages à l'écran : seulement par un test.
- Les textes anglais et allemands à l'écran.

## Ce qui reste en suspens

- Passer la migration `2026_12_25_110000` en production avant le nouveau code.
- Les conditions d'utilisation : relecture par un juriste, comme pour le reste du texte.
