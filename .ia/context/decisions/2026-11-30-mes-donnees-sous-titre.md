# `2026-11-30` — « Mes données » : le titre dans la barre, l'explication en sous-titre

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-30 : « formulaire mes données utiliser le sous-titre plutôt
  qu'un titre dans le formulaire ».
- **Ce qui est retenu** : `PersonalDataForm` sert « Mes données » en titre de barre (`navigationTitle`) et plus de titre
  de contenu ; l'explication (le fichier JSON envoyé à l'adresse vérifiée, le code d'abord) s'affiche en sous-titre, en
  gris, au lieu du style de titre que l'app donne au sous-titre d'un formulaire sans titre de barre.
- **Motif** : la demande.
- **Portée** : web (`Modules/Auth/app/Forms/PersonalDataForm.php`). L'app affiche ce qui est servi.
- **Corollaires** : aucun autre.
- **Tranché par** : l'humain (demande dans le chat)
