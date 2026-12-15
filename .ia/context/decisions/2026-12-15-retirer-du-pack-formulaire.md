# `2026-12-15` — « Retirer du pack » : un formulaire en panneau

- **Type** : décision
- **Question posée** : « faire un formulaire pour retirer une offre du pack » (humain, chat du 2026-12-15).
- **Décision** : la croix sur la carte d'une offre, dans « Offres » d'un pack, ouvre le formulaire « Retirer du pack »
  (`subscription.pack.remove_offer`, `?record={pack}.{offre}`) dans un panneau à la hauteur de son contenu, comme
  « Supprimer l'offre » : « Retirer du pack » dans la barre ; le titre de l'offre, son titre composé et son adresse ;
  ce que le retrait change (« Sa place dans « … » se libère. Elle ne sera plus affichée tant qu'elle n'entre pas dans
  un pack. ») ; « Retirer du pack » en rouge, envoyé à `DELETE /api/v1/subscription-packs/{pack}/offers/{offer}`. Le
  détenteur du pack seul ; une offre hors de ce pack : 404.
- **Capacité générique** : `ListItem::delete()` accepte un formulaire (`form`, `record`) servi à la place de la
  confirmation ; l'app l'ouvre dans un panneau qui recharge la liste une fois envoyé. La confirmation et l'envoi restent
  servis, pour une app qui ne connaît pas le formulaire. Changement côté app accordé par la demande (règle serveur
  d'abord).
- **Portée** : serveur — `PackRemoveOfferForm`, `OfferPackListing`, `ListItem` (paquet form), clé
  `pack.remove_text` (fr, en, de), `MyPacksTest` ; app — `ListItemDelete.form`, `ProfileListScreen`,
  `ProfileListScreen.test`.
- **Tranché par** : humain.
