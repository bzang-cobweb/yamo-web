# `2026-12-02` — Un point sur la cloche de la barre de « Mes offres »

- **Type** : décision
- **Complète** : 2026-12-02-barre-mes-offres.md
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « pourquoi j'ai des notifications non lues par le
  propriétaire mais l'icone des notifications sur le menu ne le signale pas ? » ; explication (la barre de « Mes
  offres » ne portait aucun état ; la cloche des onglets de l'app, cachée sur cette page, compte bien tout) et
  proposition ; réponse : « oui, fais-le ».
- **Ce qui est retenu** : un onglet de la barre de section peut servir `dot` (du non lu là-bas). `OfferListing` le met
  sur « Notifications » dès qu'une notification reçue sur l'une de ses offres, supprimées comprises, n'est pas lue.
  L'app dessine le même point que la cloche des onglets (10, couleur principale, sans chiffre), l'annonce aux lecteurs
  d'écran (« Notifications, Non lue »), et recharge la barre au retour sur la page et à chaque changement d'onglet.
- **Motif** : la demande.
- **Portée** : web (`Listing::sectionTabsFor` doc, `OfferListing`, tests `OfferApiTest`, `NotificationFiltersTest`) ;
  app (`ListSection`, `ListSectionTab`, son test).
- **Tranché par** : l'humain (accord dans le chat)
