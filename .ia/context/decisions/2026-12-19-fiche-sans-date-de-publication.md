# `2026-12-19` — Fiche publique d'une annonce sans date de publication

- **Type** : décision
- **Question posée** : « page publique annonce enlever la date de publication ».
- **Ce qui est retenu** : la fiche d'une annonce ne sert plus `published_on` (`null`) ; l'app n'affiche plus « Publiée
  le … ». `published_at` reste dans la réponse (donnée brute, non affichée).
- **Portée** : web (`OfferDetailResource`). App : aucun changement.
- **Tranché par** : humain
