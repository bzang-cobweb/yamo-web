Remplace en partie : 2026-11-21-pastille-sur-la-photo.md (pour « Mes offres » : le compteur des demandes en attente sur
la photo, à la place du statut)

# `2026-12-02` — « Mes offres » : les demandes en attente en bas de la carte, le statut reste sur la photo

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « je ne suis pas convaincu du tag du nombre de demandes
  en attente car on perd la visibilité du statut » ; deux options présentées (le compteur en bas avec les autres, ou les
  deux sur la photo) ; réponse : « fais la première option ».
- **Ce qui est retenu** : un compteur coloré peut être servi « en bas » (`ListItem::counter(..., atBottom: true)`,
  servi `at_bottom`) : l'app le montre en bas de la carte, avec les autres compteurs, dans sa couleur d'étiquette, à la
  taille des compteurs, et ne le pose plus sur la photo ; le statut y reste. `OfferListing` sert ainsi « N demandes en
  attente » (orange), avant « N notifications non lues ». Sans `at_bottom`, rien ne change ailleurs.
- **Motif** : la demande.
- **Portée** : web (`ListItem`, `OfferListing`, `BookingApiTest`) ; app (`ListItemCard`, `ListItemCounter`, test).
- **Tranché par** : l'humain (choix dans le chat)
