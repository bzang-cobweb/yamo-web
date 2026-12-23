# Contrat — Annuler une prolongation impayée

- **Demande** : « préparer le contrat pour la prolongation impayée » (humain, chat du 2026-12-23).
- **Validation** : validé par l'humain le 2026-12-23 (« Valider le contrat »), avec les défauts des deux questions.

## Ce que j'ai compris

Un membre demande à prolonger son pack, puis change d'avis ou s'est trompé de formule. Aujourd'hui il est bloqué :

- un pack n'a qu'un paiement en attente à la fois : tant que la demande est là, « Prolonger » n'est plus proposé ;
- un pack en cours ne se supprime pas ; un pack terminé se supprime, mais avec tout son historique et ses messages ;
- seule l'équipe peut débloquer, en refusant la demande.

Le membre pourra **annuler sa demande de prolongation** lui-même. Le pack ne change pas.

**Seule une demande en attente s'annule** (précisé par l'humain, 2026-12-23) : validée, refusée ou déjà annulée, elle ne s'annule
plus, ni par le membre ni par l'équipe.

### Où

Un lien rouge **« Annuler la prolongation »**, sous les autres liens, au-dessus de « Supprimer » quand il y est, sur :

- la page d'un pack d'annonces ;
- la page d'une mise en avant (« À la une », « En vedette dans la région ») ;
- la page « Abonnement » d'un partenaire et celle de sa mise en vedette.

Il ouvre un panneau de confirmation, avec la formule, le montant et la référence :

> Annuler cette prolongation ? Votre pack ne change pas. Si vous avez déjà payé, n'annulez pas : écrivez-nous depuis « Messages ».

### Quand

| Le pack | « Annuler la prolongation » |
|---|---|
| en cours, prolongation en attente de paiement | oui |
| terminé, prolongation en attente de paiement | oui : il reste terminé, avec son historique |
| jamais payé (première demande) | non : « Supprimer » existe déjà et fait la même chose |
| dernière demande validée, refusée ou déjà annulée | non |

### Ce qui se passe

- La demande passe au statut **« Annulée »** (nouveau, gris). Elle n'est pas effacée : l'équipe la retrouve avec sa référence.
- La fin du pack, ses annonces et ses paiements passés ne bougent pas.
- « Paiement en attente » disparaît. « Prolonger » revient selon la règle habituelle : dans les derniers jours, ou une fois le
  pack terminé. Le membre peut choisir une autre formule ; elle aura une nouvelle référence.
- Les rappels ne parlent plus de ce paiement ; celui de la fin du pack propose de nouveau de prolonger.
- Dans le fil du pack, une étape « Prolongation annulée ». Ni e-mail ni SMS au membre : c'est lui qui vient de le faire.

### Côté équipe

- La demande quitte la liste des paiements à traiter et son compteur ; elle se retrouve avec le filtre « Annulée ».
- « Valider » et « Refuser » n'y sont plus proposés.
- L'équipe ne reçoit pas de message : il n'y a rien à faire.

## Qui peut

Qui gère le pack, comme pour « Prolonger » : son détenteur ; pour un partenaire, chacun de ses administrateurs, même si un autre
a fait la demande. L'équipe garde « Refuser », avec un motif.

## Découpage prévu

1. Le statut « Annulée », partout où un statut s'affiche ou se filtre. Pas de migration : la colonne accepte déjà ce texte.
2. L'annulation, demande verrouillée : si l'équipe valide au même instant, une seule des deux actions passe.
3. Le lien et le panneau de confirmation sur les quatre pages.
4. L'étape dans le fil ; textes en français, anglais et allemand.
5. Tests, `docs/packs.md`, décision consignée.

Serveur seulement : le lien rouge et son panneau existent déjà dans l'app pour « Supprimer ».

## Critères de succès

- Une prolongation annulée laisse la fin du pack, ses annonces et ses paiements validés exactement comme avant.
- Après l'annulation, dans les derniers jours du pack, le membre peut demander une autre formule, avec une nouvelle référence.
- Validée par l'équipe juste avant, elle ne s'annule plus : le membre lit qu'elle est déjà traitée, et garde sa prolongation.
- Annulée juste avant, l'équipe ne peut plus la valider.
- Le lien n'existe pas pour un pack jamais payé, ni sans demande en attente ; un autre compte reçoit une erreur « introuvable ».
- Un autre administrateur du partenaire peut annuler ; un simple membre du partenaire, non.
- Aucun rappel ne donne plus le montant ni la référence d'une demande annulée.
- Le fil montre l'étape ; aucun e-mail ni SMS ne part ; aucun message non lu pour l'équipe.
- La suite complète des tests passe ; essai refait sur MariaDB, puis annulé.

## Questions ouvertes (défaut appliqué sans réponse)

- **Le membre a payé, puis annulé quand même** : l'équipe ne peut pas valider une demande annulée (défaut). Elle rend les jours
  avec « Ajouter des jours », motif et référence à l'appui ; le montant n'entre alors pas dans les paiements du pack. Sinon :
  laisser l'équipe valider une demande annulée, tant qu'aucune autre n'est en attente ou validée depuis.
- **Annuler d'office** une prolongation jamais payée : non (défaut), elle attend que le membre ou l'équipe agisse. Sinon :
  30 jours après la demande, avec une étape dans le fil.

## Ce que j'ai décidé seul

- Le lien et l'envoi portent la **demande**, pas le pack : un panneau resté ouvert n'annule jamais la demande qui l'aurait remplacée.
- Le statut s'écrit « Annulé », au masculin, comme « Validé » et « Refusé » : c'est l'abonnement qui le porte.
- Le fil, sa carte et « Paiement » reviennent au dernier abonnement non annulé : « Validé », et non « Annulé », pour un pack qui court.
- Au back-office, « Traité par » montre le membre qui a annulé.
- Les autres administrateurs d'un partenaire voient l'étape dans le fil, sans message non lu.

## Ce qui a été fait

- Statut « Annulé » : filtre et fiche du back-office, historique des abonnements, étapes remises par `conversations:reset`.
- `SubscriptionService::cancelExtension`, demande verrouillée ; règle `UserSubscriptionPolicy::cancel` ;
  `POST /api/v1/subscriptions/{demande}/cancel`, qui répond 422 avec un mot si la demande est déjà traitée.
- Panneau `PackCancelExtensionForm`, lien sur les pages d'un pack, des mises en avant, de l'abonnement d'un partenaire et de sa mise
  en vedette ; textes en français, anglais et allemand.
- `CancelExtensionTest` (6 tests) ; suite complète : 1 415 tests passent. Essai sur MariaDB, puis annulé.
- `docs/packs.md`, décision `2026-12-23-annuler-une-prolongation-impayee`.

## Ce que je n'ai pas vérifié

- Le lien et le panneau à l'écran, dans l'app.
- Deux actions vraiment simultanées (le membre annule, l'équipe valide) : testées l'une après l'autre, dans les deux ordres.

## Ce qui reste en suspens

- Un membre qui a payé puis annulé : ses jours se rendent avec « Ajouter des jours », sans que le montant entre dans ses paiements.
