# `2026-12-17` — Cartes à image : la place du menu ⋮ seulement s'il paraît

- **Type** : décision
- **Question posée** : « les pastilles sont elles sur la même ligne sur les cards ? », puis « Oui, corrige l'app »
  (humain, chat du 2026-12-17) : sur « Mes partenaires », « Expire dans 3 jours » et « Paiement en attente » passaient
  sur deux lignes, la place du bouton ⋮ étant gardée à droite alors que ces cartes n'ont pas de menu.
- **Décision** : à côté d'une image, la ligne des pastilles ne garde la place du bouton ⋮ que si la carte a des entrées
  de menu (« Modifier », ses actions, « Retirer ») ; sinon, les pastilles ont toute la largeur.
- **Mécanisme** : app — `ListItemCard` (`hasMenuEntries` au lieu de `menu` pour `besideMenu` sur la ligne des
  pastilles). Changement d'app accepté ; dans la nouvelle version déjà nécessaire.
- **Portée** : app ; test `ProfileListScreen.test`.
- **Tranché par** : humain.
