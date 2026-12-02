# `2026-12-02` — Cartes de « Mes offres » : vues et favoris en pastille, même sans note

- **Type** : décision
- **Complète** : 2026-12-02-mes-offres-avis-favoris.md
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « il y'a des cards avec les vues et les favoris qui
  sans tag ».
- **Ce qui est retenu** : les vues et les favoris placés à côté des étoiles (`beside_rating`) sont toujours en
  pastille. La pastille ne dépendait plus que de la note servie (`rating.show_count`) : une offre sans avis n'en
  avait pas.
- **Motif** : défaut de la condition dans l'app (`ListItemCard`) ; rien de nouveau n'est fixé côté app.
- **Portée** : app (`ListItemCard`, `ProfileListScreen.test`). Rien côté serveur.
- **Tranché par** : l'humain (signalement) ; la correction : décidé seul.
