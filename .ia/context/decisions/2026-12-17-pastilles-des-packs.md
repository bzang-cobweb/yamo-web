# `2026-12-17` — Les pastilles des packs comme celles des partenaires

- **Type** : décision
- **Question posée** : « les packs renommer les pastilles comme pour abonnement », puis « avec les options 1 et 2 »
  (humain, chat du 2026-12-17).
- **Décision** : sur les cartes « Mes packs » et la page d'un pack :
  - en cours : « Expire le … », ses derniers jours « Expire dans 3 jours », « Expire demain », « Expire aujourd'hui »
    (vert) — avant « En cours jusqu'au … » ; les derniers jours : le délai de « Prolonger » de ses offres ;
  - fini : « Expiré le … » (gris) — avant « Terminé » ;
  - option 1 : une prolongation qui attend son paiement ajoute « Paiement en attente » (orange) ;
  - option 2 : fini avec un paiement en attente, « Paiement en attente » seul ;
  - premier achat pas encore payé : « Paiement en attente » ; refusé : « Refusé » (inchangés).
  Sur la carte, plus de « Terminé le … » en détail (la date est dans la pastille) ; sa référence quand il n'est pas en
  cours et qu'un abonnement attend son paiement.
- **Mécanisme** : `SubscriptionPack::stateTags()` (et `extendDays()`), `PackSpaceMenu::page()`, `MyPackListing::item()` ;
  textes `subscription.pack.expires_*`, `expired_on` (fr, en, de). `statusTag()` reste pour le fil d'abonnement.
- **Portée** : serveur seulement ; tests `MyPacksTest`, `PackPurchaseTest`.
- **Tranché par** : humain.
