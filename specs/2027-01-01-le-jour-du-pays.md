# 2027-01-01 — « Aujourd'hui » est le jour du pays

Validation : oui, par l'humain le 2027-01-01 (« Valider le contrat »).

Demande (chat du 2027-01-01) : « corriger l'heure UTC. qu'est ce que tu comptes faire ? », puis « Préparer le contrat ».

## Ce qui se passe aujourd'hui

Le serveur compte les jours en heure UTC. Au Cameroun (UTC+1), entre minuit et 1 h, il croit encore être la veille :

| À 0 h 30 à Douala, le 2 janvier | L'app actuelle | Attendu |
|---|---|---|
| Annuler une réservation qui commence le 2 | encore possible | plus possible, le jour est arrivé |
| Une demande sans réponse pour le 1er | encore en attente | expirée |
| Le calendrier de l'annonceur | le 1er est le jour courant | le 2 |
| Un pack qui finit le 1er | encore en cours | terminé |
| Une vue de l'annonce | comptée le 1er | comptée le 2 |

- Les rappels prévus à 10 h partent à 11 h, heure de Douala.
- Seuls « Réserver » et les dates de la recherche suivent déjà l'heure du pays (`Country::today()`, décision 2026-11-25-fuseau-par-pays).
- L'écart est d'une heure au Cameroun. Il serait de 5 à 13 heures pour New York ou Auckland.

## Ce que je propose

### 1. Une seule règle

**« Aujourd'hui » est le jour du pays de ce dont on parle** : celui de la réservation, de l'annonce, du partenaire ou du pack. Jamais celui
du téléphone, ni du membre : un client en Suisse qui réserve à Douala suit le jour de Douala.

- Chacun a déjà son pays enregistré (vérifié en local : aucun pack ni aucune réservation sans pays). Une réservation garde le sien, même si
  son annonce est effacée.
- Un pays sans fuseau (3 territoires sur 245) suit l'heure du serveur, comme aujourd'hui.
- Dans une liste qui mélange des pays, chaque ligne suit le sien.

### 2. Où elle s'applique

| Domaine | Ce qui change de jour à minuit dans le pays |
|---|---|
| **Réservations** | annuler (client et annonceur), « tardive », expirée, terminée, déclarer une absence, « dans 3 jours / demain / aujourd'hui », « À venir / En cours / Passées », arrivées et départs du jour |
| **Calendrier** | le mois et le jour courants, les jours passés, bloquer un jour, le calendrier exporté |
| **Avis** | la date limite pour donner ou modifier un avis, sa publication par le délai |
| **Packs et mises en avant** | le début, la fin, les jours restants, « Prolonger », la pause d'une suspension |
| **Statistiques** | le jour où une vue ou un clic est compté, les 7 et 30 derniers jours |
| **Modération** | les réservations « à venir » et « commencées » quand une annonce est désactivée ou un compte suspendu |

« Tardive » compte ses 48 heures depuis minuit **dans le pays**, et non depuis minuit UTC.

### 3. Les tâches automatiques

| Tâche | Aujourd'hui | Proposé |
|---|---|---|
| « C'est demain », invitation et rappel d'avis, fin de pack | 10 h UTC | **10 h dans le pays** |
| Réservation terminée | 0 h 05 UTC | peu après minuit dans le pays |
| Notes recalculées après le délai des avis | 0 h 15 UTC | peu après minuit dans le pays |
| Demande expirée | chaque heure | pareil, avec le jour du pays |

Elles passent toutes les heures et ne traitent que les pays où c'est l'heure. Personne ne reçoit deux fois le même rappel : ce qui l'empêche
aujourd'hui reste en place. Le cron du serveur ne change pas.

### 4. Ce qui ne change pas

- **Les heures enregistrées** : elles restent en UTC. Pas de migration, aucune donnée modifiée.
- **Les heures affichées** (« 17 déc. 2026 17:01 ») : déjà à l'heure du pays choisi dans l'app.
- **Les délais en heures ou en jours depuis un instant** : rappel après 72 heures, code de vérification, invitation d'un partenaire,
  suppression d'un compte, annonce « nouvelle ».
- **L'âge minimum** et la date de naissance : un écart de quelques heures n'y change rien d'utile.
- **Les filtres par date du back-office** : ils restent en UTC.
- **L'app** : le rond autour du jour courant, dans les calendriers, suit l'horloge du téléphone. Il ne diffère que pour un membre qui regarde
  une annonce d'un autre fuseau, et ne décide de rien : ce qui est possible est toujours servi.

### Pourquoi ne pas régler tout le serveur sur Douala

Ce serait plus court, mais les heures déjà enregistrées seraient lues avec une heure d'écart, et tout serait à refaire au deuxième pays.

## Découpage

1. **La règle** : le jour d'un pays pour un modèle (`Country::today()`, qui existe) et pour une requête. Dans une requête, les pays sont
   regroupés par jour courant : il n'y en a jamais plus de trois à la fois sur Terre.
2. **Réservations, calendrier, avis, modération.**
3. **Packs, mises en avant, statistiques.**
4. **Tâches automatiques.**
5. **Un test garde-fou** : il échoue si du code de ces domaines reprend le jour du serveur, pour que l'écart ne revienne pas.
6. **Documentation et décision.**

## Critères de succès

1. À 23 h 30 UTC (0 h 30 à Douala), chacune des cinq lignes du premier tableau donne le résultat attendu.
2. Au même instant, une réservation ou un pack à New York suit encore la veille, et à Auckland le jour d'Auckland ; une liste qui les
   mélange est juste pour chaque ligne.
3. Une règle donne la même réponse sur la page d'une réservation, dans les listes et dans les compteurs.
4. « Tardive » commence 48 heures avant minuit à Douala, à la minute près.
5. Chaque rappel part à 10 h dans le pays, une seule fois, même si la tâche passe 24 fois dans la journée.
6. En pleine journée, rien ne change à l'écran pour un membre au Cameroun.
7. L'accueil, la recherche et « Mes réservations » ne font pas plus d'une requête de plus.
8. Les requêtes sont vérifiées sur MariaDB comme sur SQLite, et toute la suite de tests passe.

## Risques

- **Beaucoup d'endroits** : une centaine de lignes dans une trentaine de fichiers. C'est le rôle des étapes et du test garde-fou.
- **La recherche et l'accueil** lisent la période d'affichage à chaque requête : leur temps sera mesuré avant et après.
- **Le jour de la mise en ligne** : mettre le code en place hors de la tranche 10 h – 11 h, sinon un rappel du jour pourrait être sauté.

## Ce que j'ai décidé seul

- Les tâches gardent leur commande ; `--hour=10` les limite aux pays où il est 10 h. Sans `--hour`, elles traitent tous les pays.
- Le calendrier de toutes ses annonces suit le pays choisi dans l'app : il ne montre déjà que les annonces de ce pays.
- Une date limite d'avis ou une période de pack s'affiche comme le jour qu'elle est : elle aurait reculé d'un jour à New York.

## Ce qui a été fait

- La règle (`CountryDay`, `HasLocalDay`), appliquée aux réservations, au calendrier, aux avis, à la modération, aux packs, aux mises en avant
  et aux statistiques ; les tâches par heure locale ; un test garde-fou ; la documentation et la décision.
- Mesuré en local, avec et sans fuseaux : accueil 18 ms, recherche 11 ms dans les deux cas ; une requête de plus au maximum.
- Contrôle indépendant : non conforme d'abord, un pays sans fuseau ne recevait plus de rappel. Corrigé, avec un test, ainsi que la date du
  reçu.

## Ce que je n'ai pas vérifié

- Les écrans de l'app, regardés après minuit à Douala.
- Le cron du vrai serveur.

## Ce qui reste en suspens

- Là où le changement d'heure saute minuit (Le Caire, Santiago…), la note d'une annonce est recalculée une nuit plus tard, une fois par an.
