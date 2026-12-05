Remplace en partie : 2026-12-03-pastilles-ligne-du-bas.md (la place des vues et des clics à côté d'une image)

# `2026-12-05` — Sur les cartes de « Mes partenaires », les vues et les clics sont sous le slogan

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « déplacer les tags après le slogan dans cards mes
  partenaires », précisé : « je parlais de déplacer les tags nombre de vues et nombre de clics ».
- **Ce qui est retenu** : sur une carte à image à côté (`image_layout: side`), les pastilles servies à côté des étoiles
  (`beside_rating` : vues, favoris, clics) sont dans la colonne de droite, sous le titre et le sous-titre (le slogan) ;
  la ligne du bas ne garde que les compteurs (« 2 messages non lus ») et disparaît sans compteur. Les pastilles de
  statut restent au-dessus.
- **Motif** : la carte se lit d'un bloc : logo, nom, slogan, chiffres ; seule l'action à faire reste en bas.
- **Portée** : app seulement : `ListItemCard`, `ProfileListScreen.test.tsx` ; seule « Mes partenaires » a ces cartes.
  **Nouvelle version de l'app** nécessaire.
