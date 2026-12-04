# `2026-12-04` — Abonnements proposés : un écran pour en choisir un ; table `user_subscriptions`

- **Type** : décision
- **Remplace en partie** : 2026-12-03-abonnements.md (un seul prix par type dans les réglages, une durée en jours)
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « pour prolonger ou prendre un abonnement, prévoir un écran
  au niveau de l'app qui liste les différents abonnements avec la possibilité d'en sélectionner 1 seul […] (prévoir 1
  mois, 3 mois, 6 mois et 12 mois). il y aura donc une table user_subscriptions » ; réponses aux questions : par type
  (offre, partenaire), par pays, un prix à 0 possible ; puis « le nombre de mois doit être indiqué dans le formulaire par
  le back-office » et « la table formules c'est la table abonnements ».
- **Ce qui est retenu** :
  - Table `subscriptions` : les abonnements proposés, par type (`offer`, `partner`), par pays, d'une durée en mois saisie
    au back-office, avec un prix dans la devise du pays (0 : gratuit) et « Proposé » (oui/non). Une seule durée par type
    et par pays. La migration crée pour chaque pays actif 1, 3, 6 et 12 mois, gratuits, pour les offres et les
    partenaires ; le back-office les règle, en ajoute (autres durées), ou les retire de l'app.
  - Table `user_subscriptions` (l'ancienne `subscriptions`, renommée) : les abonnements pris, avec l'abonnement choisi
    (`subscription_id`) et sa durée en mois (`months`, à la place de `days`).
  - Dans l'app, « Prolonger » (menu ⋮ des cartes de « Mes offres » et « Mes partenaires ») ouvre un formulaire servi,
    `subscription.extend` : « Prolonger « … » », jusqu'à quand il est affiché, comment se paie un abonnement payant, puis
    les abonnements proposés pour son type et son pays, un seul à choisir (« 3 mois · 13 500 FCFA », « 3 mois ·
    Gratuit »), et « Choisir cet abonnement ». Pas de « Prolonger » sans abonnement proposé.
  - Choisir : comme avant (gratuit, prolongé tout de suite ; payant, en attente, notification avec montant, durée,
    référence et instructions ; validé ou refusé au back-office). La prolongation est de la durée en mois.
  - Back-office « Paiements » : « Abonnements » (les proposés : créer, modifier, ne plus proposer ; pas de suppression)
    et « Abonnements des membres » (les pris : valider, refuser). Plus de prix dans les réglages ; les instructions de
    paiement restent.
  - Le compteur d'une demande en attente devient « Paiement en attente · STAY-XXXXXX » (tenait sur deux lignes).
- **Défauts retenus sans question** : le choix se fait avec le bouton radio existant (une ligne par abonnement, sans
  changement de l'app) ; le message après l'envoi est le même pour un abonnement gratuit ou payant (l'app ne lit pas de
  message renvoyé) ; un nouveau pays n'a aucun abonnement tant que le back-office n'en crée pas.
- **Motif** : la demande.
- **Portée** : web : module `Subscription` (modèles `Subscription` et `UserSubscription`, `SubscribableTypes`,
  `SubscriptionExtendForm`, `SubscriptionService::plansFor`/`planFor`, `ExtendAction`, ressources Filament
  `SubscriptionResource` et `UserSubscriptionResource`, policies, traductions, tests) ; trait `HasDisplayPeriod`
  (prolonger de `$months` mois) ; `Offer`, `Partner` (plus de prix propre) ; contrôleurs « extend » (le champ
  `subscription`) ; `Setting`, `SettingResource`. Migrations `2026_12_14_100000_create_subscription_plans`,
  `2026_12_14_110000_drop_subscription_prices_from_settings`. Rien dans l'app mobile ; vu dans le simulateur (l'écran
  des abonnements, sans envoi).
- **Tranché par** : l'humain (demande et réponses dans le chat).
