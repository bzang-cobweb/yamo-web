# `2026-11-30` — Notifications : les messages ont leur propre choix de canaux

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-30, sur les points à ajouter au menu « Notifications » :
  « fais le point 2, le point 4 je vais le faire » (point 2 : séparer « Messages » de « Activité du compte » ;
  point 4 : les notifications push, que l'humain fera).
- **Ce qui est retenu** :
  - Un groupe « Messages » (`NotificationSettings::MESSAGES`), après « Activité du compte » : e-mail, SMS,
    notifications push, tous cochés par défaut. Il couvre les messages des membres au sujet d'une offre
    (`OfferMessageReceived`) et ceux adressés à un partenaire (`PartnerMessageReceived`).
  - `User::notificationChannels($group)` lit le groupe demandé (`account_activity` par défaut) ; les deux envois de
    messages passent `MESSAGES`, tous les autres restent sur « Activité du compte ».
  - L'aide de « Activité du compte » ne parle plus des messages. Textes en fr, en et de.
- **Motif** : la demande. Les messages sont nombreux ; on peut les garder dans l'app tout en recevant les demandes par
  e-mail ou SMS.
- **Constaté, laissé en l'état** (signalé à l'humain le 2026-11-30) : « Rappels », « Offres » et « Nouveautés » ne
  pilotent encore aucun envoi (l'invitation à laisser un avis suit « Activité du compte ») ; la case push est gardée
  pour les notifications push à venir, aucune n'est encore envoyée.
- **Portée** : web (`NotificationSettings`, `User`, `NotificationSettingsForm`, `OfferMessageReceived`,
  `PartnerMessageReceived`, `lang/*/notifications.php`). L'app affiche le formulaire servi.
- **Corollaires** : aucun autre.
- **Tranché par** : l'humain (choix dans le chat)
