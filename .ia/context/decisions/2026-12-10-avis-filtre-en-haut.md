# `2026-12-10` — « Avis » : une seule liste, la vue en filtre servi en boutons au-dessus de la recherche ; « Espace client », « Espace annonceur », « Espace partenaire »

Remplace : 2026-12-10-avis-onglets-en-haut.md (les trois listes reliées par des onglets en haut)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-10 : « est-ce que les 3 boutons peuvent être des filtres ? », puis
  « garder la position des boutons mais comme filtre ? » ; Claude a décrit le changement ; l'humain : « oui fais-le ». En
  cours de route : « renommer les espaces par espace client, espace annonceur et espace partenaire ».
- **Décision** :
  - Un filtre de liste peut être servi « en haut » (`Field::onTop()`, `placement: 'top'`) : l'app le dessine en boutons
    au-dessus de la recherche (`FilterButtons`), une option par bouton, la choisie pleine ; il n'est ni dans le panneau
    « Filtres » ni dans son badge, et reste après « Réinitialiser » (comme un filtre caché). Mécanisme général,
    réutilisable par toute liste.
  - « Avis » et « Avis clients » sont une seule liste, `offer.my_reviews` (`MyReviewsListing`) : filtre caché `role`
    (`client`, `advertiser`) et filtre `view` en haut (« Avis en attente » `pending`, « Vos avis » `given`, « Avis sur
    vous » `received`), obligatoire, `pending` par défaut. Les entrées de « Mon espace » l'ouvrent sur la bonne vue
    (en attente s'il y en a, sinon « Vos avis » côté client, « Avis sur vous » côté annonceur) : le filtre d'une entrée
    du menu peut dépendre du compte (`ProfileMenuLinks`).
  - En tête : « N avis à donner » en attente, sinon « N avis » ; recherche sur le titre de l'offre.
  - Retirés : les trois listes `offer.reviews.to_give/given/received`, les onglets en haut
    (`Listing::sectionTabsOnTop`, `section_tabs_position`) et leur ligne dans l'app. Gardé : la barre d'onglets du bas
    (« Mes offres »), dont un onglet pose désormais ses filtres servis avant d'ouvrir sa liste.
  - Les groupes de « Mon espace » : « Espace client », « Espace annonceur », « Espace partenaire » (Customer area,
    Advertiser area, Partner area ; Kundenbereich, Anbieterbereich, Partnerbereich).
- **Nom** : `offer.reviews` était déjà la liste des avis d'une offre ; d'où `offer.my_reviews`.
- **Portée** : web (`packages/form` : `Field`, `Listing`, `ListingResource` ; Offer, Partner, Auth) ; app :
  `FilterButtons`, `ProfileListScreen`, `isFixedFilter`, types `placement` — changement de l'app demandé par l'humain.
- **Tranché par** : l'humain
