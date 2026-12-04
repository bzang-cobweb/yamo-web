# `2026-12-04` — Écrire à l'équipe depuis une notification d'abonnement, et lui répondre au back-office

- **Type** : décision
- **Complète** : 2026-12-03-abonnements.md, 2026-11-26-messages-editeur.md
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « un propriétaire peut-il dans une notification
  d'abonnement envoyer un message ? » (non) ; puis « ok ajouter le bouton écrire et enlever le bouton voir » ; à la
  question « pourquoi une table des messages ? », « ok sans table, suis l'existant et une seule notification même si
  plusieurs membres comme c'est déjà le cas ».
- **Ce qui est retenu** :
  - sur la page d'une notification d'abonnement (et d'un de ses messages), le bouton du bas est « Écrire » pour qui gère
    l'offre ou le partenaire ; plus de « Voir ». Il ouvre le formulaire `subscription.message` (un message, en panneau,
    « Écrire à l'équipe », sous-titre « Référence … ») ; l'envoi : `POST /api/v1/subscriptions/{id}/messages` ;
  - comme les messages d'une offre, sans table : chaque message est une seule notification
    (`SubscriptionMessageReceived`), envoyée à l'autre partie, dans le fil de l'abonnement (`subscription:offer:x` ;
    pour un partenaire son fil de groupe, que lisent tous ses comptes), son auteur en `user_id`, le texte en bulle ;
  - du propriétaire : au compte du back-office prévenu des demandes (page Application), à défaut au premier super
    administrateur ; de l'équipe : à celui qui a pris l'abonnement s'il le gère encore, sinon au premier qui le gère ;
  - au back-office, dans la liste des abonnements pris, l'action « Messages (n) » montre l'historique (lu dans ces
    notifications, `from_team` dit qui écrit : « Administrateur » pour l'équipe) et envoie la réponse ; pour qui peut
    traiter les abonnements, à tout moment ;
  - le type « Abonnement » du filtre des notifications comprend ces messages.
- **Motif** : la demande ; suivre l'existant (les messages d'une offre).
- **Portée** : web : `SubscriptionMessageReceived`, `SubscriptionMessageForm`, `SubscriptionMessageController`, route,
  `SubscriptionService::message()`, `UserSubscriptionPolicy` (`message`, `reply`), `AddSubscriptionToNotificationThread`,
  `SubscriptionNotificationFilter`, `UserSubscriptionTable`, traductions ; tests `SubscriptionTest`,
  `UserSubscriptionResourceTest`. Rien dans l'app (formulaire en panneau et bouton du bas déjà gérés).
- **Corollaires** : sans compte du back-office prévenu ni super administrateur, un message n'est envoyé à personne.
- **Tranché par** : l'humain.
