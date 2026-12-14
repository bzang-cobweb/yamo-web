# `2026-12-14` — Une formule cachée reste visible en cours

- **Type** : décision
- **Question posée** : « ajouter un boolean pour afficher ou pas un pack ou un abonnement » ; la case « Proposé »
  existait déjà.
- **Réponse de l'humain** : « le but est de la cacher de la liste et de la sélection mais continuer à la voir si elle
  est en cours pour un utilisateur ou un partenaire ».
- **Ce qui est retenu** : pas de nouvelle colonne : la case « Proposé » (`active`) fait cela. Décochée, la formule n'est
  plus dans « Tarifs », « Prolonger » ni la formule gratuite d'office (`Subscription::scopeOfferedFor`, seul lecteur) ;
  les abonnements et packs déjà pris restent sur la page de l'offre ou du partenaire, dans l'historique et le fil. Son
  aide au back-office le dit désormais.
- **Motif** : une seule règle, déjà en place.
- **Portée** : `subscription.plans.help_active` ; test `SubscriptionPackTest`.
- **Corollaires** : un pack dont toutes les formules de sa taille sont décochées ne peut plus être prolongé.
- **Tranché par** : l'humain ; réutiliser « Proposé », la session
