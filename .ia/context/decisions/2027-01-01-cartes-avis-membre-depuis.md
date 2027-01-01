# `2027-01-01` — Cartes d'avis de l'annonceur : « Membre depuis » sous le nom du client

- **Type** : décision
- **Demande de l'humain** : « coté annonceur, vos avis et avis à donner mettre membre depuis ... là ou on met souvent la date ».
- **Ce qui est retenu** : sous le nom du client, « Membre depuis nov. 2026 », le même texte que dans les panneaux d'avis.
- **Motif** : la place de la date est libre quand le client n'est pas l'auteur de l'avis (2027-01-01-vos-avis-annonceur-client-en-tete).
- **Corollaires** : « Avis clients » garde la date de l'avis ; rien pour un compte supprimé. Côté app, aucun changement : `date_text` servi seul (`ListItem::dateText()`).
- **Portée** : `MyReviewsListing`, « Avis à donner » et « Vos avis » de l'annonceur.
- **Tranché par** : l'humain.
