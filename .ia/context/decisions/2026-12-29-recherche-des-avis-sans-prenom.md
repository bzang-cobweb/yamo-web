# `2026-12-29` — La recherche dans les avis d'une annonce ignore le prénom

- **Type** : décision
- **Demande de l'humain** : « Corriger », sur le constat que la recherche acceptait le prénom de l'auteur.
- **Décision** : dans la liste des avis d'une annonce, la recherche porte sur le commentaire et le nom d'utilisateur, plus sur le prénom.
- **Motif** : la liste est publique et n'affiche que le nom d'utilisateur ; chercher un prénom permettait de le deviner.
- **Portée** : `OfferReviewListing::search()`, serveur seulement.
- **Tranché par** : l'humain.
