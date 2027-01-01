# `2027-01-01` — Une annulation n'est « tardive » que par l'annonceur

- **Type** : décision
- **Demande de l'humain** : « le délai d'annulation est dans l'annonce non ? », puis « Oui, corriger ».
- **Ce qui est retenu** : un client qui annule respecte le délai de l'annonce (une visite : jusqu'à la veille), sinon il ne peut pas annuler ; il n'est donc jamais dit en retard. Le délai du back-office (48 heures par défaut) ne concerne plus que l'annonceur, qui annule jusqu'à la veille.
- **Motif** : avec le délai d'1 jour par défaut, un client dans les règles était annoncé « Annulation tardive » à l'annonceur.
- **Corollaires** : le panneau « Annuler » du client, l'e-mail et le SMS à l'annonceur n'en parlent plus ; réglage, documentation et conditions d'utilisation disent la même chose (conditions à relire par le juriste). Les annulations déjà notées ne changent pas.
- **Portée** : `BookingService::markCancelled()`, `BookingCancelForm`. Change le contrat 2026-12-25-annulation-tardive.
- **Tranché par** : l'humain.
