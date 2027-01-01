# `2027-01-01` — L'app défile jusqu'à un message d'erreur sans champ

- **Type** : décision
- **Demande de l'humain** : « Oui, corriger » (chat du 2027-01-01), à la proposition que l'app défile jusqu'au message d'erreur.
- **Ce qui est retenu** : après un envoi refusé, l'app défile jusqu'au premier champ en erreur ; sans champ (réseau coupé, trop de tentatives, erreur générale), jusqu'au message écrit sous les champs.
- **Corollaire** : une erreur sur un champ caché se lit en message, au lieu de ne rien afficher.
- **Motif** : dans un formulaire long, ce message était derrière la barre du bouton ; on croyait que rien ne s'était passé.
- **Portée** : mobile seulement, `DynamicForm`, donc tous les formulaires. Ce comportement ne peut pas être servi : sans réseau, le serveur n'est pas joint.
- **Tranché par** : l'humain.
