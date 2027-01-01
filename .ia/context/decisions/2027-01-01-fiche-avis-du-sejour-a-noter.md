Remplacée par : 2027-01-01-avis-depuis-la-reservation.md

# `2027-01-01` — Sur une annonce, le bouton parle de l'avis du séjour qu'il ouvre

- **Type** : décision
- **Demande de l'humain** : « bouton modifier votre avis sur l'annonce voir écran ouvre un nouveau ».
- **Ce qui est retenu** : un client qui a fait plusieurs séjours dans le même logement voit « Donner votre avis » quand le séjour à noter n'a pas le sien, « Modifier votre avis » quand il l'a ; l'avis retiré depuis l'annonce est celui-là.
- **Motif** : le libellé venait de son avis le plus récent, le formulaire du séjour à noter : deux séjours différents.
- **Corollaires** : sans séjour à noter, son avis le plus récent, comme avant ; tant qu'un séjour reste à noter, l'avis d'un séjour plus ancien ne se retire pas depuis l'annonce.
- **Portée** : `Offer::ownReview()`, `OfferDetailResource`, `OfferPolicy::deleteReview()`, `OfferReviewController::destroy()`.
- **Tranché par** : l'humain.
