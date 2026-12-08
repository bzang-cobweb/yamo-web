# `2026-12-08` — Conversations, étape 6 : remise à zéro au lieu de reprise

Remplace (en partie) : 2026-12-08-contrat-conversations.md — l'étape 6 « Reprise de l'existant » et ses critères

- **Type** : décision
- **Question posée** : l'étape 6 prévoyait une migration de données qui reprend chaque ancien fil en conversation (messages
  dédoublonnés, lectures, retour arrière). L'humain, dans le chat, le 2026-12-08 : « deleting all existings and insert
  new one ».
- **Ce qui est retenu** : pas de reprise. La commande `conversations:reset` (jamais en production) supprime toutes les
  conversations (participants et messages en cascade), les échanges sur une offre (`offer_messages`) et les anciennes
  notifications de message (`BookingMessageReceived`, `OfferMessageReceived`, `SubscriptionMessageReceived`), puis
  recrée : les demandes de démonstration et leurs conversations (`booking:reset`), les conversations de validation des
  partenaires (`partner:reset`), et les étapes de chaque abonnement existant (`SubscriptionService::replay` : demandé,
  puis validé ou refusé, à leurs dates, sans prévenir personne, déjà lues). Les alertes d'étapes d'abonnement restent
  dans « Notifications » et ouvrent leur conversation recréée.
- **Motif** : l'app n'est pas déployée, les données sont de démonstration ; une reprise aurait coûté une migration, son
  retour arrière et sa vérification par comptage, pour des fils jetables.
- **Corollaires** : les anciens messages échangés (demandes, offres, abonnements) sont perdus ; les séjours semés pour les
  avis, sans fil, n'ont pas de conversation tant que personne n'y écrit. Fait sur MariaDB le 2026-12-08 : 44
  conversations supprimées et 11 anciennes notifications de message ; recréées 33 `booking`, 11 `validation`,
  8 `subscription` (10 abonnements).
- **Portée** : web (`app/Console/Commands/ResetConversationsCommand.php`, `SubscriptionService`). Expire si l'app part
  en production avec des conversations réelles : une reprise ou une conservation redevient nécessaire.
- **Tranché par** : l'humain
