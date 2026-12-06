# `2026-12-06` — Liste de radios : hauteur au plus, défilement dans un cadre, comme les cases

Complète : 2026-11-25-cases-hauteur-fixe.md

- **Type** : décision
- **Question posée** : « formulaire offre quand montrer l'adresse type de champ avec liste de radio limiter la hauteur et scroll. faire comme la liste des checkbox ».
- **Ce qui est retenu** : dans l'app, un champ `radio` sans `display: cards` s'affiche comme les cases multiples : un cadre bordé (1 px, coins 8), une hauteur au plus `CHECKBOX_GROUP_MAX_HEIGHT` (260), au-delà la liste défile dans son cadre. Les radios en cartes (formules d'abonnement) ne changent pas. Vaut pour tous les champs radio, dont « Quand montrer l'adresse » du formulaire de l'offre.
- **Motif** : demande de l'humain ; même rendu pour les deux listes de choix.
- **Portée** : mobile, `RadioField.tsx` (capacité générique de l'app, changement côté app demandé explicitement) ; il faut une nouvelle version de l'app. Rien côté serveur.
- **Corollaires** : `DynamicForm.test.tsx` (cadre et hauteur de la liste de radios).
- **Tranché par** : humain, 2026-12-06
