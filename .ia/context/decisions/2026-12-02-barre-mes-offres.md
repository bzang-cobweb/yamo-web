Remplacée en partie par : 2026-12-09-sans-notifications-execution.md

# `2026-12-02` — « Mes offres » : une barre en bas, mes offres et les notifications de mes offres

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « ajouter un menu au footer avec une icone pour la liste
  de mes offres et une icone pour la liste des notifications qui concernent mes offres » ; précisé par ses choix : en
  bas de « Mes offres » (une barre propre à l'espace propriétaire), et « tout ce qui touche mes offres » ; plan
  présenté (un filtre et une barre servis, deux capacités génériques de l'app) ; réponse : « Oui, lance-le ».
- **Ce qui est retenu** :
  - Serveur : filtre caché des notifications `my_offers` (`OfferNotificationFilter::MY_OFFERS`) : les notifications
    dont l'offre (`data.offer_id`) est l'une des siennes, supprimées comprises (demandes reçues et leur suivi, messages
    reçus sur ses offres). Une liste peut servir une barre de bas de page (`Listing::sectionTabsFor()`, `section_tabs`) :
    onglets avec libellé, icône (`ios`, `android`), cible (une liste servie `list`, ou un écran de l'app nommé `screen`)
    et filtres déjà choisis. `OfferListing` en sert deux : « Mes offres » (`offer.mine`) et « Notifications »
    (`screen: notifications`, `my_offers: 1`).
  - App : `ListSection` (route `/profile/lists/[list]`) montre la liste et, si elle en sert une, sa barre fixe en bas ;
    un onglet bascule sur place. Écrans nommés connus : `notifications` (`NotificationsScreen` avec ses propres filtres,
    rangés à part, et le filtre imposé) ; un nom inconnu n'est pas proposé. L'onglet Notifications de l'app ne change
    pas.
- **Motif** : la demande ; barre et filtre servis (règle `serveur-d-abord`), capacités de l'app acceptées.
- **Portée** : web (`packages/form` `Listing`, `ListingResource` ; `OfferNotificationFilter`, `OfferListing`, textes
  `offer` ; tests `NotificationFiltersTest`, `OfferApiTest`) ; app (`ListSection`, `NotificationsScreen`, types, route
  des listes ; tests).
- **Tranché par** : l'humain (choix et accord dans le chat)
