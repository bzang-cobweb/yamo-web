# 2026-12-19 — Sans `opens_in`, une page ; le serveur dit tout le reste

Tranché par : l'humain, chat du 2026-12-19 (« si opens_in absent on affiche en page c'est la règle », « Je valide » le
contrat `specs/2026-12-19-ouverture-sans-indication-en-page.md`).

- L'app n'a qu'une règle : sans `opens_in`, une page (un formulaire compris). Plus de défaut par endroit.
- Le serveur sert `modal` ou `sheet` partout où ce n'est pas une page ; à la livraison, chaque endroit s'ouvre comme
  avant.
- Une liste montrée dans un panneau : ses éléments ne peuvent pas ouvrir une page ; l'app ne fait rien de spécial,
  c'est la liste qui sert `sheet` (« c'est côté serveur qu'on corrige si le cas existe »).
