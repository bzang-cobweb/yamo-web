# `2026-12-02` — Cartes de « Mes offres » : adresse sans pays, nombre d'avis, nombre de favoris

- **Type** : décision
- **Complète** : 2026-12-02-mes-offres-adresse-vues.md
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « qu'est ce qu'il faut ajouter, retirer des cards mes
  offres ? » ; quatre propositions (pays retiré de l'adresse, ville retirée de la ligne du type, nombre d'avis à côté
  des étoiles, nombre de favoris à côté des vues) ; réponse : « Les quatre », puis « mais garder la ville dans le
  titre ».
- **Ce qui est retenu** :
  - L'adresse sous le titre saisi : la rue, le code postal et la ville, sans le pays (la liste est celle du pays
    courant). La ligne du type garde sa ville.
  - Après les étoiles, la note et le nombre d'avis, « 4,7 (3) » : `ListItem::rating(..., showCount: true)`, servi
    `rating.show_count`, dessiné par `ItemReviews`.
  - À côté des vues, un cœur et le nombre de membres qui ont gardé l'offre dans une liste nommée, chacun une fois
    (« Récemment consultés » ne compte pas) : `ListItem::saves()`, servi `saves` (`offer::offer.list.saves`,
    fr/en/de), dessiné par `ViewsCount` (`icon="heart"`).
- **Motif** : la demande.
- **Portée** : web (`ListItem`, `OfferListing`, textes `offer`, `OfferCountersApiTest`) ; app (`ItemReviews`,
  `ViewsCount`, `ListItemCard`, types, test).
- **Tranché par** : l'humain (choix dans le chat)
