# `2026-12-07` — La page d'une notification « Avis » reprend le texte de sa carte

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-07 : « reprendre le texte de la card dans le détail d'une
  notification avis ».
- **Ce qui est retenu** :
  - **L'encadré.** La page d'une invitation d'avis n'a ni fil ni en-tête. Elle sert le texte de sa carte dans un
    encadré (`boxes: [{title: '', text: …}]`), par exemple « Votre séjour du 29 nov. 2026 au 2 déc. 2026 à « Maison
    meublée à Bastos ». », au-dessus de la date et du bouton.
  - **Le mécanisme.** Le type le demande (`'page_text' => true` dans `OfferNotificationFilter::types()`) ;
    `NotificationFilters::hasPageText()` le lit, et la clé est documentée dans le contrat `NotificationFilter`.
- **Motif** : la demande. Avant, la page ne montrait que la date et le bouton.
- **Portée** : web (`NotificationFilter`, `NotificationFilters`, `NotificationResource`, `OfferNotificationFilter`,
  `NotificationFiltersTest`). Rien dans l'app : elle affiche déjà les encadrés servis.
- **Tranché par** : l'humain
