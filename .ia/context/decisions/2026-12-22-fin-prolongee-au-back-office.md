# `2026-12-22` — Back-office : la nouvelle fin d'un pack repris s'affiche sous la période payée

- **Type** : décision
- **Question posée** : « Afficher la nouvelle fin du pack sur l'abonnement repris ? », après les captures : « Période
  obtenue » gardait l'ancienne fin et laissait croire le pack terminé.
- **Décision** : « Oui, affiche-la » (humain). Liste et détail des « Abonnements Membres » gardent la période payée et
  montrent dessous « Prolongé jusqu'au 16 janv. 2027 » quand le pack finit plus tard.
- **Motif** : la période payée est une preuve d'achat ; la fin réelle est celle du pack.
- **Portée** : `UserSubscription::extendedUntilLabel`, `SubscriptionPack::latestPeriod`. Rien n'est enregistré en plus.
- **Corollaires** : seul le dernier abonnement validé du pack la montre ; les précédents sont dépassés par les achats
  suivants. Pendant la pause, rien : la fin n'est connue qu'à la réactivation.
- **Tranché par** : humain.
