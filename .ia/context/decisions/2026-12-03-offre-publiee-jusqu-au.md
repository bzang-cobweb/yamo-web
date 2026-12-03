# `2026-12-03` — Offre publiée : « Publiée jusqu'au … » dans la pastille

- **Type** : décision
- **Remplace en partie** : 2026-11-19-expiration-mes-logements.md (la date dans la ligne)
- **Question posée** : l'humain, dans le chat, le 2026-12-03 : « faire pareil pour les offres publiées uniquement
  publiée jusqu'au xxx » (comme 2026-12-03-statut-en-ligne-jusqu-au pour les partenaires).
- **Ce qui est retenu** : sur une carte de « Mes offres », une offre publiée dont la période payée court montre
  « Publiée jusqu'au 30 juin 2027 » (date courte) dans sa pastille ; échue, ou d'un autre statut, son libellé seul. La
  ligne en gras ne porte plus « Payé jusqu'au … » ni « Paiement échu le … » (textes `offer.list.expires` et
  `offer.list.expired` retirés) ; « Payé à partir du … » y reste tant que la période n'a pas commencé.
- **Motif** : la demande ; la même lecture que les partenaires.
- **Portée** : web (`OfferListing`, textes `offer`, `OfferApiTest`). Rien dans l'app.
- **Tranché par** : l'humain (demande dans le chat) ; garder « Payé à partir du » : décidé seul.
