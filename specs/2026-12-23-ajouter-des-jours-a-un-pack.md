# Contrat — Ajouter des jours à un pack, au back-office

- **Demande** : « points restants suspension et pack ? », puis « Préparer le contrat » pour « Ajouter des jours » (humain, chat
  du 2026-12-23).
- **Validation** : validé par l'humain le 2026-12-23 (« Valider le contrat »), avec les défauts des trois questions.

## Ce que j'ai compris

Aujourd'hui, la fin d'un pack ne bouge que par un paiement validé ou par la fin d'une suspension. L'équipe ne peut pas rendre des
jours : ni à un compte supprimé puis restauré, dont les packs ont continué de courir, ni après une erreur, ni pour un geste
commercial.

Sur la fiche d'un pack, un bouton **« Ajouter des jours »**. L'équipe saisit :

| Champ | Règle |
|---|---|
| Nombre de jours | obligatoire, de 1 à 365 |
| Motif | obligatoire, gardé pour l'équipe : le membre ne le voit pas |

Avant de confirmer, la fenêtre montre la fin actuelle, la nouvelle fin et qui sera prévenu.

### Ce qui se passe, selon le pack

| Le pack est… | Effet |
|---|---|
| en cours | sa fin est repoussée d'autant de jours |
| terminé | il repart aujourd'hui, pour ce nombre de jours ; ses annonces encore dedans et publiées s'affichent de nouveau |
| en pause (compte suspendu) | sa fin est repoussée ; il reste en pause, et ces jours s'ajoutent à ceux qui lui restaient à la réactivation |
| terminé, d'un compte suspendu | ces jours lui sont comptés en entier à la réactivation |
| jamais payé, ou refusé | pas de bouton : c'est le paiement qui le démarre |
| d'un compte supprimé | pas de bouton : restaurer d'abord le compte |
| une mise en avant dont l'annonce est supprimée | pas de bouton : il n'y a plus rien à mettre en avant |

- **Tous les types** : pack d'annonces, « À la une », « En vedette dans la région », abonnement d'un partenaire et sa mise en
  vedette.
- **Ce n'est pas un achat** : aucun abonnement à 0 FCFA n'est créé, les montants et le nombre de paiements ne changent pas.
- **Une prolongation en attente de paiement** reste en attente ; validée ensuite, elle s'ajoute après ces jours.
- **Les rappels** repartent pour la nouvelle fin, comme après une prolongation.

### Ce que lit le membre

Une seule personne, comme pour les rappels : celle qui a pris le dernier abonnement, sinon une autre qui gère le pack.

> L'équipe Stay a ajouté 10 jours à « Pack 5 annonces ». Il se termine maintenant le 14 janvier 2027.

- Dans le fil du pack, par e-mail et par SMS, sur les mêmes canaux que « Abonnement validé ». Pas de message non lu pour l'équipe.
- **Compte suspendu** : seulement dans le fil, sans date de fin, qu'il lit à son retour. Rien par e-mail ni SMS : aucun message ne
  parle de ses packs pendant une suspension.
- **Personne à prévenir** (partenaire sans administrateur joignable) : les jours sont ajoutés, et la fenêtre le dit avant.

### Ce que garde l'équipe

Sur la fiche du pack, un onglet **« Jours ajoutés »**, s'il y en a : date, nombre de jours, ancienne et nouvelle fin, motif, par qui.
Rien ne s'y modifie ni ne s'y supprime.

## Qui peut

Qui peut modifier les abonnements, comme pour valider un paiement ; le super administrateur toujours. Qui ne peut que voir les
abonnements lit l'onglet, sans le bouton.

## Découpage prévu

1. Une table des jours ajoutés (migration additive), pour l'historique.
2. Un service qui ajoute les jours, pack verrouillé : deux clics au même instant n'ajoutent qu'une fois.
3. Le bouton et l'onglet au back-office.
4. Le message au membre et sa ligne dans le fil, en français, anglais et allemand.
5. Tests, `docs/packs.md` et `docs/blocage-et-suspension.md`, décision consignée.

Serveur seulement : rien à changer dans l'app.

## Critères de succès

- 10 jours ajoutés à un pack en cours repoussent sa fin de 10 jours exactement, et ses annonces restent affichées jusque-là.
- Ajoutés à un pack terminé hier, son dernier jour est dans 9 jours, aujourd'hui compris ; ses annonces publiées reviennent.
- Ajoutés pendant une suspension, le pack reste en pause ; à la réactivation, il lui reste ses jours d'avant, plus 10.
- Le nombre d'achats, leurs montants et leurs périodes payées ne changent pas.
- Une prolongation validée ensuite s'ajoute à la nouvelle fin.
- Le membre reçoit un message, un seul, dans sa langue, sans le motif ; un compte suspendu ne reçoit ni e-mail ni SMS.
- Le bouton n'existe pas pour un pack jamais payé, un compte supprimé, une mise en avant sans annonce, ni sans le droit de modifier.
- Un rappel déjà parti pour l'ancienne fin repart pour la nouvelle.
- L'onglet garde qui, quand, combien et pourquoi, même si le membre de l'équipe a supprimé son compte.
- La suite complète des tests passe ; essai refait sur MariaDB, puis annulé.

## Questions ouvertes (défaut appliqué sans réponse)

- **Retirer des jours ajoutés par erreur** : non (défaut) ; la fenêtre montre la nouvelle fin avant de confirmer. Sinon : un
  nombre négatif, sans jamais descendre sous la fin payée.
- **Rendre d'office les jours perdus** quand l'équipe restaure un compte supprimé : non (défaut), l'équipe décide au cas par cas.
  Sinon : à la restauration, chaque pack reprend avec les jours qui lui restaient le jour de la suppression, comme après une
  suspension.
- **Prévenir le membre** : toujours (défaut). Sinon : une case « Prévenir le membre », cochée d'avance.

## Hors de ce contrat

- Ajouter des jours à plusieurs packs à la fois, par exemple après une panne.
- Les remboursements, qui se règlent hors de l'app.
- Annuler une prolongation impayée, et prévenir l'équipe quand un partenaire n'a plus d'administrateur joignable : à part.

## Ce que j'ai décidé seul

- **Double clic** : la fenêtre retient la fin qu'elle affiche. Si le pack a changé depuis (second clic, paiement validé
  entre-temps), rien n'est ajouté et l'équipe est invitée à vérifier la fin.
- **Pack terminé** : le message dit « Il court de nouveau, jusqu'au… » au lieu de « Il se termine maintenant le… ».
- **Seul administrateur d'un partenaire suspendu** : il lira le message dans le fil à son retour, comme un membre suspendu.
- **Abonnement d'un partenaire supprimé** : pas de bouton, comme une mise en avant sans son annonce.

## Ce qui a été fait

- La table `subscription_pack_days` (migration `2026_12_24_103100`), le bouton, l'onglet, le message en trois langues, `docs/packs.md`
  et `docs/blocage-et-suspension.md`.
- Suite complète : 1 408 tests passent, dont 8 nouveaux. Essai sur MariaDB, annulé : packs d'annonces, de partenaires et mises en
  avant prolongés ou repartis ; aucun achat ni montant changé.

## Ce que je n'ai pas vérifié

- La fenêtre et l'onglet dans un navigateur ; le message dans l'app ; un e-mail ou un SMS réellement reçu.

## Ce qui reste en suspens

- La migration, au déploiement.
