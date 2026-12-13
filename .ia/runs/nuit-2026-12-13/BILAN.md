# Nuit du 2026-12-13 — Stay (web)
Branche : nuit/2026-12-13 (depuis main@d0a0c222)
État : terminée avec réserves

## Ce qui attend votre attention
- Changement d'app **non commité** (dépôt mobile) : la pastille sous le titre (`ListItemCard`, types) — à commiter avec
  votre accord ; non vu dans le simulateur.
- Branche `nuit/2026-12-13` ni poussée ni fusionnée dans `main`.
- La page « Tarifs » dit toujours « Un abonnement payé et validé pour être affiché » : à revoir si une formule
  gratuite est proposée (non touché, hors demande).
- Les offres et partenaires déjà publiés sans abonnement ne reçoivent la formule gratuite qu'à leur prochain passage au
  statut publié : aucune reprise des données existantes.

## Fait
1. **Formule « Une seule fois par offre ou partenaire »** — `ee18fc3a`. Case au back-office (formulaire et colonne),
   migration additive `2026_12_23_100300_add_once_per_target_to_subscriptions` (exécutée en local). Cochée : une
   formule déjà validée pour une cible ne lui est plus proposée et le serveur la refuse. Preuves :
   `SubscriptionOncePerTargetTest`, `UserSubscriptionResourceTest`.
2. **Formule gratuite d'office** — `932b73e0`. À la publication d'une offre (ou création publiée) et à l'acceptation
   d'un partenaire, sans aucun abonnement : la formule gratuite active de son type et de son pays, la plus longue,
   validée aussitôt. Sans formule gratuite : rien. Preuve : `FreePlanByDefaultTest` (5 cas).
3. **Demandes du soir, sur la même branche** :
   - `32259675` membres d'un partenaire sans photo → icône d'utilisateur (serveur seul) ;
   - `15dccbb8` toujours un administrateur, back-office compris (premier rattaché administrateur d'office, dernier
     administrateur protégé) ; base locale : partenaires 13 à 16 remis avec un administrateur ;
   - `053cc26f` pastille « Administrateur » sous le nom (`tag.position: below`, serveur ; app non commitée) ;
   - `4f32a6fa` panneau d'un membre : e-mail et téléphone en entier, qui ouvrent l'e-mail et l'appel.

Suite complète : 1267 tests verts après les garde-fous administrateur ; module Partenaire vert après les deux derniers
commits. `bza-dev:qa-check` : **GO** sur les points 1 et 2 (0 bloquant, 0 majeur ; rapport `qa-check.md`).

## Reste à faire
- Rien sur la demande de nuit. Page « Tarifs » à revoir si une formule gratuite est proposée.

## Décidé seul
- Formule gratuite prise à la **publication** (offre) et à l'**acceptation** (partenaire), pas au brouillon ni à la
  proposition : invisibles, leurs mois gratuits seraient perdus.
- Règle dans le trait `HasSubscriptions` (événement `saved`) : tous les chemins couverts (app, back-office).
- Abonnement pris d'office sans auteur (`user_id` nul).
- « Une seule fois » vaut pour toute formule, payante comprise ; seule une souscription **validée** compte.

## Défauts trouvés
- Aucun dans le code. Une suite lancée puis arrêtée a continué dans le conteneur et ralenti la suivante (Auth 259 s au
  lieu de 12 s) : pas un défaut du projet.
