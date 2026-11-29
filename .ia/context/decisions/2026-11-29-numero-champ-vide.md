# `2026-11-29` — « Numéro de téléphone » : le champ toujours vide

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-29 : « formulaire téléphone le champ doit être vide on ne doit
  pas montrer le numéro actuel ».
- **Ce qui est retenu** : le champ `phone` du formulaire `auth.profile.phone` n'est jamais prérempli par le numéro actuel,
  même non vérifié. Seul le pays par défaut est proposé. Un numéro actuel non vérifié, saisi de nouveau, reçoit
  toujours le code qui le vérifie.
- **Motif** : la demande. Le numéro actuel n'est montré que masqué.
- **Portée** : serveur (`Modules/Auth/app/Forms/PhoneChangeForm.php`).
- **Corollaires** :
  - Remplace le préremplissage retenu par 2026-11-29-numero-et-numeros-supplementaires.
  - Le formulaire « Adresse e-mail » préremplit encore l'adresse non vérifiée : il n'a pas été changé.
- **Tranché par** : l'humain (demande dans le chat)
