# Contrat — Ce que peut un simple membre d'un partenaire

- **Demande** : « les membres doivent pouvoir tout lire mais ne peuvent poser aucune action à part écrire », précisée par une liste
  de sept points, puis par « les membres ne voient que les informations » : ils les lisent, sans les modifier (humain, chat du
  2026-12-23).
- **Validation** : validé par l'humain le 2026-12-23 (« Valider le contrat »), avec le défaut de la question.

## Ce que j'ai compris

Un partenaire a des **administrateurs** et de **simples membres**. Un simple membre peut ceci, et **rien d'autre** :

| | Il voit | Il peut |
|---|---|---|
| 1. Informations | la page et ses valeurs : présentation, contact, logo | — |
| 2. Membres | la liste et le panneau de chaque membre | **quitter le partenaire** |
| 3. Validation | le fil, et la page publique du partenaire | **y écrire** |
| 4. Abonnement | la page, « Paiement », les abonnements passés, le fil | **y écrire** |
| 5. En vedette | la page, « Paiement », le fil | **y écrire** |
| 6. Historique | la liste des modifications | — |
| 7. Statistiques | les chiffres | — |

### Ce qui change par rapport à aujourd'hui

- **Informations** : aujourd'hui cachées à un simple membre. Il les lit, et aucune ligne ne s'ouvre. Seul un administrateur les
  modifie, comme décidé le 2026-11-27.
- **Abonnement** : aujourd'hui une ligne qui ne s'ouvre pas. La page s'ouvre, avec la formule, le montant, la référence, le statut,
  comment payer, et le fil, anciens messages compris.
- **En vedette** : aujourd'hui caché. Sans abonnement de mise en vedette, il le reste : cette ligne ne sert alors qu'à en choisir un.
- **Membres, Validation, Historique, Statistiques, page publique, quitter** : déjà ainsi.

### Ce qu'il ne peut pas faire

Modifier les informations, choisir un abonnement, prolonger, annuler une prolongation, mettre en vedette, supprimer un abonnement ou le partenaire, inviter,
voir ou annuler une invitation, retirer un membre, nommer un administrateur. Rien ne s'affiche pour ces actions, et le serveur les
refuse si on les appelle quand même.

### Qui perd ou gagne l'accès

- **Administrateur redevenu simple membre** : il garde les fils d'abonnement et de mise en vedette. Cela remplace un point de la
  décision du 2026-12-22, qui l'en faisait sortir.
- **Membre retiré ou parti** : il ne lit plus rien, comme aujourd'hui.
- **Membres déjà là** : l'accès est immédiat, sans reprise de données.

### Les alertes

- Un message d'un simple membre arrive à l'équipe comme celui d'un administrateur, à son nom. Au back-office, « Membre » ou
  « Administrateur » suit le nom : l'équipe sait si celui qui demande peut décider.
- Un paiement traité, un rappel ou une réponse de l'équipe dans les fils d'abonnement avertit toujours une seule personne, un
  administrateur actif : e-mail, SMS et non lu (voir la question).

## Découpage prévu

1. Séparer deux droits aujourd'hui confondus : **lire** l'abonnement d'un partenaire et y écrire (tous ses membres), et le
   **gérer** (ses administrateurs). Les actions gardent le droit de gérer.
2. « Informations » à lire pour tous les membres.
3. Les pages « Abonnement » et « En vedette », le panneau « Paiement » et les abonnements passés, sans leurs actions.
4. Les fils d'abonnement et de mise en vedette ouverts à tous les membres.
5. Tests, `docs/packs.md`, décision consignée.

Serveur seulement : l'app affiche ce que le serveur lui donne. Pas de migration. Les packs d'annonces ne changent pas.

## Critères de succès

- Un simple membre fait chacun des sept points, et lit les mêmes valeurs qu'un administrateur.
- Il lit les informations ; les modifier, même directement, lui est refusé.
- Aucune page ne lui montre une autre action ; chacune, appelée directement, lui est refusée.
- Il écrit dans les trois fils ; l'équipe reçoit son message, à son nom et avec son rôle, et peut lui répondre.
- Un paiement validé avertit toujours une seule personne, un administrateur actif.
- Un compte qui n'est pas du partenaire reçoit « introuvable » partout.
- Retiré du partenaire, il ne lit plus aucun fil ; redevenu simple membre, il les lit encore.
- Rien ne change pour un administrateur, ni au back-office.
- La suite complète des tests passe.

## Question ouverte (défaut appliqué sans réponse)

- **Marquer les fils d'abonnement non lus pour tous** quand l'équipe écrit ou traite un paiement : non (défaut), seulement pour
  l'administrateur averti ; les autres voient le message en ouvrant le fil. Sinon : non lu pour tous les membres, l'e-mail et le SMS
  restant pour un seul.

## Ce que j'ai décidé seul

- Les informations se lisent une ligne par champ, « Non renseigné » si le champ est vide, le logo en tête de la page.
- Le compte de l'équipe, s'il est simple membre d'un partenaire, y reste le compte de l'équipe : la lecture de ses fils ne change pas.
- « Messages » s'affiche pour un membre arrivé après l'abonnement ; un administrateur nommé après coup en profite aussi.
- « Lire » et « gérer » sont deux droits du pack (`SubscriptionPackPolicy::read`, `manage`). Le filtre « Membre » du back-office
  ne trouve toujours que les packs que le compte gère.
- `ExtendAction::pageTarget` est supprimé : la page « Abonnement » s'ouvre maintenant pour tous.

## Ce qui a été fait

- Pages « Informations » (à lire), « Abonnement », « En vedette », panneau « Paiement », liste des abonnements passés.
- Fils d'abonnement et de mise en vedette ouverts aux membres, en lecture et en écriture ; rôle affiché dans les deux fils du
  back-office (fr, en, de).
- `PartnerMemberRightsTest` (7 tests) ; les tests de l’ancienne règle adaptés dans quatre fichiers ;
  suite complète : 1 425 tests passent.
- Essai sur MariaDB, puis annulé.
- `docs/packs.md`, `docs/blocage-et-suspension.md`, décision `2026-12-23-ce-que-peut-un-membre-d-un-partenaire`.

## Ce que je n'ai pas vérifié

- Les pages à l'écran, dans l'app et au back-office.

## Ce qui reste en suspens

- La liste des abonnements passés est ouverte aux membres, mais aucune page n'y mène, pour un administrateur non plus.
- Quand l'équipe répond à un simple membre dans un fil d'abonnement, c'est l'administrateur qui est averti, pas lui.
- Prévenir l'équipe quand elle suspend le seul administrateur d'un partenaire : pas demandé.
