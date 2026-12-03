# Abonnements : prolonger l'affichage, paiement hors de l'app, validation au back-office

Validation : non — exécuté en mode nuit le 2026-12-03

## Demande

Dans le chat, le 2026-12-03 : « vu que le paiement se fera hors de l'application, quel système pour permettre de valider
un paiement et de le prolonger ? » ; proposition (une demande de prolongation, payée hors de l'app avec une référence,
validée au back-office ; prix à 0 = validée tout de suite) ; « par son propriétaire » (sens non tranché) ; puis
`/bza:nuit faire le travail mais la table n'est pas prolongations mais abonnements.`

## Ce que j'ai compris

- « Prolonger » (offre dans « Mes offres », partenaire dans « Mes partenaires ») crée un **abonnement** : une ligne de la
  table `subscriptions`, liée à l'offre ou au partenaire, avec la durée, le montant, une référence courte et un statut.
- Montant à 0 (prix non réglé) : l'abonnement est validé tout de suite et la période prolongée, comme aujourd'hui.
- Montant > 0 : l'abonnement attend. Son propriétaire reçoit une notification avec le montant, la référence et les
  instructions de paiement (texte réglé au back-office). La carte dit « Prolongation en attente de paiement ».
- Au back-office, une liste des abonnements ; « Valider le paiement » (moyen, référence de la transaction) prolonge la
  période et prévient le propriétaire ; « Refuser » (motif) le prévient.
- Le jour des paiements : seul le prix change, au back-office (page Application).

## Découpage

1. Module `Subscription` : table, modèle, statut, service (demander, valider, refuser), trait `HasSubscriptions` pour
   l'offre et le partenaire, notifications.
2. Réglages : prix d'un abonnement d'offre et de partenaire, instructions de paiement (traduites).
3. Offre : « Prolonger » passe par le service ; la carte montre l'abonnement en attente.
4. Partenaire : « Prolonger » dans le menu de la carte de « Mes partenaires », même service.
5. Back-office : ressource « Abonnements » (liste, filtres, valider, refuser), permissions.
6. Tests, décisions, bilan.

## Critères de succès (état observable)

- Prix non réglé : « Prolonger » prolonge tout de suite et un abonnement validé, de montant 0, est enregistré.
- Prix réglé : « Prolonger » enregistre un abonnement en attente avec une référence unique ; le propriétaire reçoit une
  notification qui dit le montant et la référence ; la période ne change pas ; « Prolonger » n'est plus proposé tant
  qu'il attend ; la carte le dit.
- Au back-office, valider prolonge la période (après sa fin si elle court, sinon d'aujourd'hui) et prévient le
  propriétaire ; refuser le prévient avec le motif ; un abonnement traité ne se traite plus.
- Un partenaire se prolonge de la même façon depuis « Mes partenaires », par un de ses administrateurs.
- Toute la suite de tests passe ; aucun changement dans l'app mobile.

## Ce que j'ai décidé seul

- « par son propriétaire » lu comme : l'équipe (propriétaire de l'application) valide le paiement au back-office. Pas
  d'auto-déclaration par le propriétaire de l'offre.
- Un module `Subscription` à part, qui ne connaît ni les offres ni les partenaires (interface `Subscribable`).
- Le prix est un nombre par type (offre, partenaire), compris dans la devise du pays de ce qui s'abonne : avec plusieurs
  pays de devises différentes, le même nombre vaut des montants différents.
- Gratuit : validé sans notification ; payant : une notification à chaque étape (à payer, validé, refusé), dans l'onglet
  et selon les canaux (e-mail, SMS) du destinataire.
- La demande en attente se voit en compteur orange en bas de la carte (comme les autres compteurs), qui ouvre la
  notification « Prolongation à payer ».
- Pas d'annulation d'un abonnement en attente par son propriétaire ; pas de rappel automatique.
- Groupe du back-office : « Paiements ».

## Ce qui a été fait

- Commits 7da61ee1 (module, service, réglages, « Prolonger » d'une offre et d'un partenaire) et 915e7e96 (back-office,
  permissions, tests) sur la branche `nuit/2026-12-03`.
- Tests : `SubscriptionTest` (gratuit, payant, valider, refuser, partenaire) et `SubscriptionResourceTest` (liste,
  permissions, valider, refuser) ; toute la suite passe (1132 tests).

## Ce que je n'ai pas vérifié

- L'affichage dans l'app (compteur orange, message de « Prolonger », notification) : rien n'a été envoyé depuis le
  simulateur ; seul le contenu servi est testé.
- L'envoi réel des e-mails et SMS (seul le contenu de la notification est testé).
- Le rendu de la ressource « Abonnements » dans un navigateur (testé par Livewire, pas regardé).

## Ce qui reste en suspens

- Annuler une demande en attente depuis l'app ; relancer le propriétaire qui n'a pas payé ; expirer une demande trop
  ancienne.
- Un prix par pays (ou par durée) si les devises diffèrent.
- La validation automatique par une API de paiement mobile.
