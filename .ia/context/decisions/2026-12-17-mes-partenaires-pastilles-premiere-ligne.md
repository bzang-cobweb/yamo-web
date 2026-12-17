# `2026-12-17` — « Mes partenaires » : les pastilles sur la première ligne de la carte

- **Type** : décision
- **Question posée** : « du coup mettre les pastilles sur une ligne entière dans les cards (première ligne) » (humain,
  chat du 2026-12-17), après l'ajout de « Paiement en attente » à côté de l'affichage.
- **Décision** : sur la carte de « Mes partenaires », ses pastilles (son affichage, ou sa validation tant qu'il n'est pas
  validé, puis « Paiement en attente ») sont seules sur la première ligne de la carte, sur toute sa largeur, au-dessus
  du logo et du nom ; dessous, le logo à gauche, le nom, ses vues et ses clics.
- **Remplace** : le statut sous le nom (décision 2026-12-17-mes-partenaires-statut-sous-le-nom).
- **Mécanisme** : `MyPartnerListing::item()` ne pose plus de position (`tagBottom()` retiré) ; à côté d'une image, l'app
  met déjà la ligne des pastilles en tête de carte (décision 2026-12-03-statut-ligne-entiere).
- **Portée** : serveur seulement ; test `MyPartnerApiTest`.
- **Tranché par** : humain.
