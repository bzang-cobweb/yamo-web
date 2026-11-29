# `2026-11-29` — « Numéro de téléphone » ouvre son formulaire ; « Numéros supplémentaires », juste dessous, ouvre la liste

Remplacée en partie par : 2026-11-29-sans-lien-numeros-supplementaires.md

Remplace en partie : 2026-11-29-bouton-numero-principal.md (la carte du numéro principal et « Ajouter un numéro
principal » dans la liste)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-29 : « déplace aussi user_phones dans un nouveau lien en de
  dessous du lien numéros de téléphone qu'il faut d'ailleurs renommer en numéro de téléphone ».
- **Ce qui est retenu** :
  - **Lien `phone`, « Numéro de téléphone »** : il ouvre le formulaire du numéro principal (`auth.profile.phone`),
    construit comme celui de l'e-mail :
    - un sous-titre : le numéro masqué s'il est vérifié, « Ce numéro n'est pas encore vérifié. » sinon ;
    - le champ prérempli quand le numéro n'est pas vérifié ; le renvoyer tel quel déclenche le code qui le vérifie ;
    - le champ s'appelle « Numéro » sans numéro principal, « Nouveau numéro » sinon ;
    - après l'envoi, retour au menu.
  - **Nouveau lien `extra-phones`, « Numéros supplémentaires »**, juste dessous : il ouvre la liste `auth.phones`, qui ne
    montre plus que les numéros de `user_phones` (« Rendre principal », « Vérifier », « Supprimer »), avec « Ajouter
    un numéro » en bas.
- **Motif** : la demande. Le numéro principal se gère comme l'e-mail, et les numéros supplémentaires à part.
- **Portée** : serveur (`ProfileMenuKey`, `ProfileMenuService`, `UserPhoneListing`, `PhoneChangeForm`,
  `lang/*/mobile.php`, `phones.php`, `form.php`). L'app affiche le menu et les formulaires servis, elle ne change pas.
- **Corollaires** : `phones.list.title`, `primary`, `add_primary` et `change` sont supprimés. `mobile.profile.phones`
  devient `phone` et `extraPhones`.
- **Tranché par** : l'humain (demande dans le chat)
