# `2026-12-01` — Les cartes d'une liste à plusieurs colonnes s'alignent comme l'accueil

- **Type** : décision
- **Complète** : 2026-12-01-mes-favoris-cartes-accueil.md
- **Question posée** : constat au simulateur (une liste sans photo plus courte, deux cartes d'une ligne de hauteurs
  différentes) ; proposition d'une capacité générique de l'app ; l'humain, dans le chat, le 2026-12-01 : « Oui,
  aligne-les ».
- **Ce qui est retenu** : dans toute liste servie à plusieurs colonnes (`columns` > 1), l'app réserve la place de la
  photo d'une carte sans photo (un fond neutre et une icône, comme l'accueil) et donne à chaque carte la hauteur de sa
  ligne. Rien à servir de plus : `columns` suffit. Une liste à une colonne ne change pas.
- **Complété le même jour** (« garder le même style cards dans récemment consultés ») : ces cartes prennent aussi le
  texte compact de l'accueil (taille, étoiles, texte sans retrait), mis en commun dans `List.tsx`
  (`CARD_COMPACT_TEXT`, `CARD_COMPACT_STARS`, `CARD_COMPACT_BODY`) et utilisé par `OfferCard` et `ListItemCard`.
- **Motif** : la demande ; capacité générique (règle `serveur-d-abord`), accord donné.
- **Portée** : app (`ListItemCard` `grid`, `ProfileListScreen`, `List`, `OfferCard`, leurs tests) : « Mes favoris », « Récemment consultés »
  ouverte.
- **Tranché par** : l'humain (accord dans le chat)
