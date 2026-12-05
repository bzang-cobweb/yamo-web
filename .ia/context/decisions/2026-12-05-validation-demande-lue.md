# `2026-12-05` — Partenaire traité au back-office : sa demande est lue

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « quand un partenaire est validé en backoffice, marquer
  la notification de demande comme lue ».
- **Ce qui est retenu** : quand le statut d'un partenaire change au back-office (validé ou refusé), les notifications
  de son fil non lues chez le compte prévenu des demandes (`Setting::partnerNotifyUser()`) et chez celui qui l'a traité
  sont marquées lues ; les messages du fil (`PartnerMessageReceived`) restent à lire. Le refus est traité comme la
  validation : la demande est réglée dans les deux cas.
- **Portée** : `PartnerNotifierService::statusChanged`, tests ; aucun changement de l'app.
- **Tranché par** : humain
