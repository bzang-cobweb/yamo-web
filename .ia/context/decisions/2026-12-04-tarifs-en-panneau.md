# `2026-12-04` — « Tarifs » du menu ⋮ : la liste dans un panneau

- **Type** : décision
- **Remplace en partie** : 2026-12-04-menu-abonnements.md (le lien vers un écran)
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « les liens tarifs ne fonctionne pas, ils devraient ouvrir
  dans un panel le contenu de la page tarifs sur le type correspondant ».
- **Constat** : le menu ⋮ de la barre du haut ne savait ouvrir qu'un formulaire, un écran connu ou un envoi ; le lien
  `/profile/lists/…` n'ouvrait rien.
- **Ce qui est retenu** :
  - Une entrée du menu du haut peut porter une liste servie (`list`, avec ses filtres `filter`) : l'app l'ouvre dans le
    panneau générique des listes (`ListSheet`, celui des listes de favoris), titré du titre de la liste.
  - « Tarifs » de « Mes offres » ouvre `subscription.pricing.offer`, celui de « Mes partenaires »
    `subscription.pricing.partner`, dans ce panneau (sans la barre d'onglets, sur le seul type).
- **Motif** : la demande.
- **Portée** : web : `Listing::headerAction(..., list, filter)`, `ListingResource` (`list`, `filter` sur une entrée),
  `OfferListing`, `MyPartnerListing` ; tests `OfferApiTest`, `MyPartnerApiTest`. Mobile : `ProfileListScreen`
  (`pressHeaderAction` ouvre `ListSheet`), test `ProfileListScreen`. Fixé côté app avec l'accord de l'humain (la
  demande) ; redéploiement de l'app nécessaire (sans lui, « Tarifs » ne fait rien). Vu dans le simulateur (« Mes
  partenaires » › « Tarifs »).
- **Tranché par** : l'humain (demande dans le chat).
