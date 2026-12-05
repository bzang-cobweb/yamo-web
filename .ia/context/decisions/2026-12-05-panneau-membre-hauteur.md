Remplacée en partie par : 2026-12-05-membre-formulaire-servi.md

# `2026-12-05` — Le panneau d'un membre s'ouvre à la hauteur de son contenu

- **Type** : décision
- **Complète** : 2026-12-05-membres-panneau.md
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « ouvre le panel avec une hauteur adaptée au contenu ».
- **Ce qui est retenu** : le panneau `partner.member`, ouvert depuis la liste servie des membres, s'ouvre à la hauteur de
  son contenu, comme le panneau d'un membre dans son fil. Les panneaux qui le font sont nommés dans l'app
  (`ActionPanel` : `fitsPanel`) : c'est une propriété du panneau, qui vit dans l'app ; les autres (« Avis »,
  « Statistiques », « Membres ») restent à taille maximale.
- **Portée** : app : `ActionPanel`, `ProfileListScreen`, tests (même version que 2026-12-05-page-partenaire).
- **Tranché par** : humain
