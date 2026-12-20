# `2026-12-20` — Carte d'un avis : la photo de son auteur, sinon une personne

- **Type** : décision
- **Question posée** : « carte avis dans page annonce mettre une personne » (humain, chat du 2026-12-20).
- **Décision** : sur la carte d'un avis (fiche d'une annonce et liste de ses avis), à gauche du prénom de l'auteur, sa
  photo s'il la montre (« Visibilité du profil »), sinon l'icône d'une personne, ronde, en petit.
- **Portée** : serveur (`OfferReviewResource` sert `author_photo`, la même règle que sa page de membre) et app
  (`ReviewRow`, avec le composant `Avatar` des profils), accordé par la demande ; tests `OfferReviewApiTest`,
  `MemberPrivacyTest`, `ReviewRow.test`.
- **Tranché par** : humain.
