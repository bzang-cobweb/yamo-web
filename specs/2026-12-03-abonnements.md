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
