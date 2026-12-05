# `2026-12-05` — Un formulaire d'une seule étape est servi sans étapes

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « ne pas afficher étape x sur x si une seule étape ».
- **Ce qui est retenu** : `FormResource` sert `steps` vide quand un formulaire n'a qu'une étape : l'app l'affiche en
  formulaire simple, sans « Étape 1 sur 1 » ni le grand titre de l'étape (le titre du formulaire, dans la barre, reste).
  Pour tous les formulaires, côté serveur seulement.
- **Motif** : une progression « 1 sur 1 » n'apprend rien ; servie par le serveur, la règle ne demande pas de nouvelle
  version de l'app.
- **Portée** : `packages/form` (`FormResource`) ; aucun changement de l'app.
- **Tranché par** : humain
