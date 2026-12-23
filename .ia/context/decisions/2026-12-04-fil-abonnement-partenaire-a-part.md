Remplacée en partie par : 2026-12-23-ce-que-peut-un-membre-d-un-partenaire.md
Remplacée en partie par : 2026-12-23-tout-lecteur-du-fil-averti.md
# `2026-12-04` — Les abonnements d'un partenaire dans leur propre fil, lu par ses administrateurs

- **Type** : décision
- **Remplace** : 2026-12-04-abonnements-partenaire-fil-de-groupe.md
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « pour partenaire, il y a donc 2 fils de discussion ? » ;
  constat : dans le fil de groupe du partenaire, « Écrire » écrivait tantôt aux autres comptes du partenaire, tantôt à
  l'équipe, les bulles mêlées ; « quelle est la meilleure solution ? » ; recommandé : un fil à part, comme une offre ;
  réponse : « Oui, fais-le ».
- **Ce qui est retenu** :
  - les notifications et les messages d'abonnement d'un partenaire vont dans `subscription:partner:{id}`, comme
    `subscription:offer:{id}` pour une offre ; le fil du partenaire reste la conversation entre ses comptes ;
  - les fils d'abonnement sont des fils de groupe (`SubscriptionThreads`, inscrit auprès de `NotificationThreads`) :
    chacun lit le fil de ce qu'il gère (`Subscribable::subscriptionKeysOf()` : ses offres, les partenaires qu'il
    administre ; pas un simple membre) ;
  - une seule notification par étape (demande, validé, refusé) et par message, à celui qui a pris l'abonnement s'il le
    gère encore, sinon au premier qui le gère ; les autres administrateurs la lisent dans le fil (ni e-mail ni SMS) ;
  - le compteur « Paiement en attente » d'une carte ouvre la notification visible du lecteur, reçue ou non.
- **Motif** : une conversation, un fil, un destinataire ; les paiements restent entre les administrateurs et l'équipe.
- **Portée** : web : `SubscriptionNotification::threadOf()`, `SubscriptionThreads`, `SubscriptionServiceProvider`,
  `SubscriptionService` (`notify()`, `requestNotificationLink()`), `Subscribable`, `Offer`, `Partner`,
  `SubscribableTypes::models()` ; tests `SubscriptionTest`, `UserSubscriptionResourceTest`, `PartnerThreadTest` (une
  lecture par groupe et par requête : deux groupes). Notifications locales déplacées dans leur fil. Rien dans l'app.
- **Corollaires** : en production, les notifications d'abonnement déjà envoyées à un partenaire restent dans son fil de
  groupe ; les autres administrateurs ne reçoivent plus d'e-mail ni de SMS pour une étape.
- **Tranché par** : l'humain.
