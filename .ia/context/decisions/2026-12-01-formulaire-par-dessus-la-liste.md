Remplace en partie : 2026-12-01-panneau-favoris-servi.md (le formulaire du pied de page ouvert à la place de la liste,
dans le même panneau, avec une flèche de retour)

# `2026-12-01` — Le formulaire d'une liste en panneau s'ouvre par-dessus elle

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-01 : « pourquoi quand le formulaire s'ouvre la liste disparait
  en arrière » ; explication (un seul panneau, le formulaire à la place de la liste) et proposition d'un second
  panneau par-dessus ; réponse : « Oui, par-dessus ».
- **Ce qui est retenu** : dans `ListSheet`, le formulaire de création ou du pied de page s'ouvre dans un second panneau
  (`ProfileFormSheet`), posé dans le premier pour s'afficher par-dessus ; la liste reste derrière, avec son titre.
  Chaque panneau a sa hauteur et sa croix servies. Fermer le formulaire (croix, toucher à côté, suite `back` ou
  `profile`, avec son message) revient à la liste ; la suite `close` ferme les deux. Plus de flèche de retour dans le
  panneau de la liste.
- **Corollaire (constaté au simulateur le 2026-12-01)** : un second `Modal` iOS imbriqué, fermé en même temps que le
  premier (« Créer » → suite `close`), laissait une fenêtre invisible qui bloquait toute l'app. Le formulaire est donc
  une couche dans la fenêtre du premier panneau (`SheetLayer`, `FormSheet inline`, posé dans `overlay`) : une seule
  fenêtre à fermer. Un panneau qui se ferme masque aussitôt ce qui se pose dessus (son bandeau), pour que le message
  ne s'affiche qu'une fois.
- **Motif** : la demande.
- **Portée** : app (`ListSheet`, `FormSheet`, `BottomSheet`, leurs tests). Rien côté serveur.
- **Tranché par** : l'humain (choix dans le chat)
