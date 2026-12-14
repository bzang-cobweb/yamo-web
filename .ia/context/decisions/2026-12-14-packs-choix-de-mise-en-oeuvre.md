# `2026-12-14` — Packs d'offres : choix de mise en œuvre

- **Type** : conséquence de conception
- **Question posée** : aucune ; choix faits pendant le chantier `specs/2026-12-14-abonnements-packs.md`.
- **Ce qui est retenu** :
  - Un pack est un enregistrement à part (`subscription_packs`) : type, compte détenteur, pays, formule, nombre de
    places (`max_items`), dates. Une offre y est par `offers.subscription_pack_id` ; un abonnement par
    `user_subscriptions.subscription_pack_id`. Le nombre d'offres d'une formule est `subscriptions.max_items` (1 par
    défaut) ; l'unicité d'une formule devient type, pays, durée et nombre d'offres.
  - Une cible est « en packs » si son modèle implémente `Packable` (l'offre) ; le partenaire ne l'est pas et ne change
    pas.
  - Un abonnement pris depuis une offre sans pack ouvre un pack à sa validation, aux dates que l'offre avait déjà (une
    période qui court s'allonge, comme avant). Pris depuis une offre dans un pack, il prolonge ce pack ; le fil de cet
    abonnement est celui de l'offre depuis laquelle il est pris.
  - Entrer dans un pack : premier choix du formulaire « Prolonger » (`pack.{id}`, « Ajouter à mon pack de 3 offres »,
    « 2 places libres · jusqu'au … »), sans nouvel abonnement ni message dans le fil.
  - Quitter : dépubliée (tout statut non publié), retirée, supprimée, ou passée à un autre compte ou un autre pays au
    back-office, l'offre quitte son pack et ses dates s'effacent ; republiée, elle propose de nouveau les packs et les formules.
  - Dans un pack, seules les formules de sa taille sont proposées pour le prolonger ; un abonnement en attente du pack
    bloque « Prolonger » sur toutes ses offres.
  - « Une seule fois » et la formule gratuite d'office se lisent par compte pour les offres.
  - Écrans : formules d'offre « 12 mois · Jusqu'à 5 offres » (« Pour 1 offre » à 1) sur « Tarifs », « 3 mois · 5 offres »
    dans « Prolonger » ; l'économie se compare à nombre d'offres égal ; la page d'une offre ajoute « Pack · 3 sur 5
    offres » sous « Abonnement » ; l'historique d'une offre montre aussi les abonnements de son pack ; au back-office,
    le champ et la colonne « Nombre d'offres » (offres seulement) et la colonne « Offres du pack » des abonnements.
- **Motif** : la lecture la plus simple du contrat validé (décision 2026-12-14-contrat-abonnements-packs), sans toucher
  aux partenaires.
- **Portée** : module Subscription (`SubscriptionPack`, `Packable`, `HasSubscriptionPack`, `SubscriptionService`,
  formulaires, listes, back-office), `Offer`, `OfferPolicy::extend`, `OfferSpaceMenu`, `OfferService::duplicate`.
- **Corollaires** : les dates d'une offre restent modifiables à la main au back-office et peuvent alors diverger de
  celles de son pack jusqu'à la prochaine prolongation ; les offres affichées sans abonnement (dates posées avant) ne
  sont dans aucun pack. Restent assumés (QA du 2026-12-14) : la prise d'office du pack gratuit n'est pas verrouillée
  par compte (deux publications simultanées pourraient en ouvrir deux) ; un abonnement en attente validé après la
  dépublication de son offre prolonge le pack sans elle, ou ouvre un pack pour le brouillon ; une offre d'un pack échu
  n'entre dans un autre pack qu'après être sortie du sien (dépubliée puis republiée) ; dépublier perd les jours restants.
- **Tranché par** : la session
