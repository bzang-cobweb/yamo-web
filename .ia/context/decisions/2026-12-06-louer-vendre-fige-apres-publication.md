Remplacée par : 2026-12-06-vente-type-offre.md

# `2026-12-06` — « Louer ou vendre » figé après la première publication

Complète : 2026-12-06-louer-vendre-obligatoire.md

- **Type** : décision
- **Question posée** : « faut-il permettre lors de l'édition d'une offre de changer louer ou vendre ? » — réponse : « Bloquer après publication ».
- **Ce qui est retenu** : une offre déjà publiée une fois (`published_at` renseigné, même repassée en brouillon) ne propose plus que sa valeur de « Louer ou vendre » : champ verrouillé dans l'app (`locked`, une seule option), aide « Ne change plus une fois l'offre publiée. », toute autre valeur refusée par la validation. Une offre jamais publiée reste libre. Pour changer, on crée une nouvelle offre. Le back-office reste libre.
- **Motif** : le même nombre sert de loyer et de prix de vente ; changer de nature en ferait un loyer de 45 000 000 FCFA par mois sans le dire ; les demandes reçues portent sur une offre d'une autre nature.
- **Portée** : `Domain::fixedOncePublished()` (`RentalDomain` : `transaction`), `OfferForm::fixedIfPublished()`, package `form` : un choix segmenté à une seule option est verrouillé comme une liste ; traductions `offer::rental.fixed_once_published` ; `OfferSpaceApiTest`.
- **Tranché par** : humain, 2026-12-06
