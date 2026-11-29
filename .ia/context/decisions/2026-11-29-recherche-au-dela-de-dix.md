# `2026-11-29` — Le champ de recherche d'un choix seulement au-delà de dix options

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-29 : « quand on clique sur le sélecteur de pays dans la barre du
  haut, j'ai le pannel qui s'ouvre avec un champ de recherche et un seul pays. il faut mettre le champ de recherche
  seulement si plus de x (10 par défaut) éléments ».
- **Ce qui est retenu** :
  - `OptionsModal` propose la recherche au-delà de `searchFrom` options, 10 par défaut. Le seuil valait 12 avant.
  - Le sélecteur de pays de la barre du haut (`CountrySwitcher`) ne force plus la recherche (`searchable` retiré).
  - Le choix du pays de l'écran d'entrée (`EntryScreen`) ne la force plus non plus.
- **Motif** : la demande. Un champ de recherche pour un seul pays n'a pas de sens.
- **Précision du 2026-11-29** : l'humain a demandé « adresse de résidence pourquoi le sélecteur de région a la
  recherche alors qu'il n'y a que 10 régions ? ». Un champ que le serveur sert `searchable` (la région, le pays de
  « Adresse de résidence ») ne force plus la recherche : elle n'apparaît qu'au-delà du seuil, ou de la limite
  d'affichage servie (`search_limit`). La propriété `searchable` de `OptionsModal` est retirée (`SelectField`,
  `RegionSelector`, `EntrySelect`).
- **Décidé seul** :
  - l'écran d'entrée suit la même règle, puisqu'il présente la même liste de pays ;
  - (remplacé par la précision ci-dessus) les champs `searchable` et le choix de région gardaient leur recherche forcée.
- **Portée** : app (`features/form/components/fields/OptionsModal.tsx`, `features/country/components/CountrySwitcher.tsx`,
  `features/country/screens/EntryScreen.tsx`).
- **Corollaires** : tout choix de 11 ou 12 options gagne la recherche, qui n'apparaissait avant qu'à partir de 13.
- **Tranché par** : l'humain (demande dans le chat)
