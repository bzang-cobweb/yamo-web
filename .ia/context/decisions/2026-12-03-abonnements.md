Remplacée en partie par : 2026-12-05-page-partenaire-prolonger.md

Remplacée en partie par : 2026-12-04-formules-abonnement.md (abonnements proposés par type, pays et durée ; table user_subscriptions)

# `2026-12-03` — Abonnements : « Prolonger » payé hors de l'app, validé au back-office

- **Type** : décision
- **Complète** : 2026-12-03-prolonger-offre.md, 2026-12-03-periode-a-la-publication.md
- **Question posée** : l'humain, dans le chat, le 2026-12-03 : « vu que le paiement se fera hors de l'application, quel
  système pour permettre de valider un paiement et de le prolonger ? » ; proposition : une demande de prolongation avec
  une référence, payée hors de l'app (Mobile Money), validée au back-office ; prix à 0 : validée tout de suite. Puis
  « par son propriétaire » (sens non tranché, voir plus bas) et `/bza:nuit faire le travail mais la table n'est pas
  prolongations mais abonnements.`
- **Ce qui est retenu** :
  - Module `Subscription`, table `subscriptions` : chaque « Prolonger » d'une offre ou d'un partenaire crée un abonnement
    (ce qui s'abonne, qui l'a demandé, référence `STAY-XXXXXX`, durée, montant et devise, statut, moyen et référence du
    paiement, période obtenue, qui l'a traité et quand, motif d'un refus).
  - Prix non réglé (ou 0) : l'abonnement est validé tout de suite, la période prolongée, sans notification (le message de
    l'app suffit). Prix > 0 : il attend ; les propriétaires (l'auteur d'une offre, les administrateurs d'un partenaire)
    reçoivent « Prolongation à payer » : montant, référence à mettre en motif, instructions de paiement.
  - Tant qu'il attend : plus de « Prolonger » ; un compteur orange en bas de la carte, « Prolongation en attente de
    paiement · STAY-XXXXXX », ouvre cette notification.
  - Back-office, « Paiements › Abonnements » : en attente d'abord, leur nombre dans le menu ; « Valider le paiement »
    (moyen : Orange Money, MTN MoMo, virement, espèces, autre ; référence de la transaction) prolonge (après la fin si
    elle court, sinon d'aujourd'hui) et envoie « Prolongation validée » ; « Refuser » (motif obligatoire) envoie
    « Prolongation refusée » avec le motif. Un abonnement traité ne se traite plus.
  - Réglages, onglet « Abonnements » : prix d'un abonnement d'offre, de partenaire (dans la devise du pays), instructions
    de paiement (une par langue).
  - Permissions `subscriptions.view` et `subscriptions.update`, données au rôle `admin`.
  - Activer les paiements = régler un prix. Plus tard, une API de paiement mobile appellera la même validation.
- **Lecture retenue sans réponse** : « par son propriétaire » a été lu comme « c'est le propriétaire de l'application
  (l'équipe) qui valide le paiement au back-office », la proposition faite ; pas d'auto-déclaration du paiement par le
  propriétaire de l'offre (rien n'empêcherait une fausse référence).
- **Motif** : le paiement se fait hors de l'app ; il faut une référence pour le retrouver et une preuve de chaque
  prolongation.
- **Portée** : web : module `Subscription` (modèle, statut, moyens de paiement, service, notification, `ExtendAction`,
  ressource Filament, policy, traductions fr/en/de, tests) ; `Offer` et `Partner` implémentent `Subscribable` ; routes
  `POST v1/offers/{offer}/extend` (existante) et `POST v1/partners/{partner}/extend` (nouvelle) ; `Setting`,
  `SettingResource` ; `PermissionEnum`, `RoleEnum`. Migrations `2026_12_13_090000_add_subscription_settings` et
  `2026_12_13_100000_create_subscriptions_table`. Rien dans l'app mobile (tout servi par le serveur).
- **Tranché par** : session de nuit, sur la proposition faite à l'humain (« faire le travail »).
