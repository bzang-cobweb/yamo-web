# `2026-12-08` — Liste de cases : un libellé long passe à la ligne

- **Type** : décision (correctif)
- **Question posée** : l'humain, dans le chat, le 2026-12-08 : « le padding dans la select box n'est pas correct, texte
  invisible si long » (les demandes en conflit de « Accepter »).
- **Constat** : dans `CheckboxGroupField`, le libellé d'une case ne prenait pas le reste de la ligne : un texte long
  sortait du cadre, coupé à droite.
- **Ce qui est retenu** : le libellé prend le reste de la ligne (`flex: 1`) et passe à la ligne ; toutes les listes de
  cases en profitent.
- **Portée** : app seulement (`CheckboxGroupField`) : une nouvelle version.
- **Tranché par** : Claude, correctif d'un défaut signalé par l'humain
