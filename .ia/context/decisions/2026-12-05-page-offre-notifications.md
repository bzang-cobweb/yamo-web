Remplacée par : 2026-12-05-notifications-offre-trois-liens.md (le filtre fixe : 2026-12-05-notifications-offre-filtre-fixe.md)

# `2026-12-05` — « Notifications » sur la page d'une offre

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « ajouter un menu notifications dans page détail ».
- **Ce qui est retenu** : la page d'une offre a un lien « Notifications », après « Calendrier » : les notifications de
  cette offre (demandes, messages, avis… : `data.offer_id`), ouvertes filtrées par-dessus les onglets avec un retour,
  comme depuis les compteurs de sa carte (`/notifications/filtered`, filtre `offer` posé avant) ; en deuxième ligne,
  « 2 notifications non lues » quand il y en a.
- **Motif** : suivre ce qui arrive sur une offre depuis sa page.
- **Portée** : `OfferSpaceMenu`, `OfferSpaceApiTest`. Aucun changement de l'app (le lien d'un menu pose déjà ses
  filtres avant d'ouvrir).
