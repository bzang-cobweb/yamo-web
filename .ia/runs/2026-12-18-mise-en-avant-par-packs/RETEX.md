# RETEX — mise en avant par packs

- Règle qui a trouvé un domicile : « quelle colonne de la cible porte le pack d'un type » vit dans
  `SubscribableTypes::column()` ; membres, entrée, sortie, candidats et listes la lisent au lieu de `subscription_pack_id`.
- Piège rencontré : `withCount('members')` part d'un modèle vide, donc sans type ; tout comptage de membres doit passer
  par `withMembersCount()`. Règle candidate si un autre type de pack apparaît.
- Écart de méthode : un commit du contrat a été fait sans l'accord de l'humain, puis annulé (non poussé). La règle
  « pas de commit sans accord » prime sur l'habitude de commiter le contrat validé.
