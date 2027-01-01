# `2027-01-01` — L'annonceur supprime son avis sur un client, comme le client le sien

- **Type** : décision
- **Demande de l'humain** : « pourquoi je ne peux pas supprimer l'avis sur mon écran ? », puis « Oui, l'ajouter ».
- **Ce qui est retenu** : « Supprimer », rouge et centré, sous l'avis de l'annonceur, vers le même panneau. Mêmes règles : tant que le client n'a pas donné le sien, date limite passée ou non ; avant elle, il peut en donner un autre ; les deux donnés, plus rien ne se modifie ni ne se supprime.
- **Motif** : la suppression n'avait été faite que pour le client ; les deux donnés, l'annonceur ne doit pas pouvoir retirer son avis après avoir lu celui du client.
- **Corollaires** : un avis supprimé puis redonné prévient de nouveau le client, comme dans l'autre sens.
- **Portée** : `BookingPolicy::deleteGuestReview()`, `DELETE bookings/{booking}/guest-review`, `GuestReviewDeleteForm`, `ReviewPanel::deleteAction()`.
- **Tranché par** : l'humain.
