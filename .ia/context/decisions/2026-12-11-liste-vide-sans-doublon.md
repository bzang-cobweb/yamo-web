# `2026-12-11` — Une liste vide : son texte de liste vide seul, sans titre

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-11 : « la page actuelle affiche 2 fois la même info »
  (« Aucune réservation aujourd'hui » puis « Aucune réservation pour l'instant. »), puis « garder plutôt l'autre texte et
  le faire pour tous les textes ».
- **Décision** : pour toute liste servie, quand elle est vide (première page sans élément) et qu'elle a un texte de liste
  vide, son titre (le compte « Aucune réservation … », « Aucun avis … », « Aucune offre ») n'est pas servi : le texte de
  liste vide le dit une seule fois. Une liste dont le titre n'est pas un compte mais ce dont elle parle (l'historique d'un
  abonnement : le nom de l'offre ou du partenaire) le garde (`hidesHeadingWhenEmpty() = false`).
- **Motif** : la demande ; une seule fois l'information.
- **Portée** : paquet des listes (`Listing::hidesHeadingWhenEmpty`, `ListingResource`), `SubscriptionHistoryListing` ;
  serveur seulement.
- **Tranché par** : l'humain.
