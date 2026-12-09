# `2026-12-09` — « Messages » : un filtre « Statut » par sujet

Complète : 2026-12-09-filtre-messages-offres-partenaires.md

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-09 : « ajouter filtre statut pour offres -> demandes ;
  offres -> abonnement ; partenaires -> validation ; partenaires -> abonnement ».
- **Ce qui est retenu** : sous « Sujet », un filtre « Statut » (puces) propre au sujet coché :
  - **Offres → Demandes** : le statut de la demande tel qu'affiché (en attente, acceptée, refusée, annulée, terminée,
    expirée ; `BookingFilters::applyStatuses`) ;
  - **Offres → Abonnement** et **Partenaires → Abonnement** : le statut du dernier abonnement de l'offre ou du partenaire
    (en attente de paiement, validé, refusé ; `UserSubscription::targetsWhoseLatestIs`) ;
  - **Partenaires → Validation** : le statut du partenaire (en validation, validé, refusé).
  - Chaque sujet déclare son statut avec lui (`ConversationListing::about()`, clé `status`).
- **Décidé seul** : un filtre de statut ne s'affiche, et ne filtre, que si son sujet est le seul coché (l'app n'affiche un
  champ dépendant de puces que si chaque puce cochée lui correspond) ; « Abonnement » se lit sur le dernier abonnement de
  la cible, celui que montre sa conversation.
- **Portée** : web (modules Conversation, Offer, Partner, Subscription). App : aucun changement.
- **Tranché par** : l'humain
