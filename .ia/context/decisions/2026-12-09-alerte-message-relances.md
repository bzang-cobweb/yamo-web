# `2026-12-09` — L'alerte d'un message est relancée trois fois, espacée

- **Type** : décision
- **Question posée** : « if email or sms is not sent during conversation, it will not be resent ? », puis « space out
  the retries » (l'humain, dans le chat, le 2026-12-09). Constat : le worker local tourne avec `--tries=3` sans
  attente ; trois échecs en quelques secondes, et l'alerte finit dans `failed_jobs`, jamais renvoyée seule.
- **Ce qui est retenu** : `MessageReceived` porte ses propres essais : `tries = 4` (un essai, trois relances) et
  `backoff()` = 60, 300, 900 secondes ; ils priment sur le `--tries` du worker. Chaque canal (e-mail, SMS) est une tâche
  à part : l'un peut réussir quand l'autre est relancé. Après le quatrième échec, `failed_jobs`
  (`ddev artisan queue:retry all` pour renvoyer).
- **Décidé seul** : seule l'alerte d'un message est concernée ; les alertes d'étapes (demandes, partenaires,
  abonnements) gardent le réglage du worker.
- **Corollaires** : une relance n'a lieu que si l'envoi lève une erreur ; le futur `SmsSender` d'un vrai fournisseur
  doit lever une erreur sur un échec, sinon le SMS perdu passe pour envoyé. La production n'a pas encore de worker
  configuré.
- **Portée** : web (module Conversation).
- **Tranché par** : l'humain
