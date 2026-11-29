# `2026-11-29` — Plus de lien « Numéros supplémentaires » dans le menu

Remplace en partie : 2026-11-29-numero-et-numeros-supplementaires.md (le lien `extra-phones`)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-29 : « enlever le lien numéros supplémentaires ».
- **Ce qui est retenu** : `ProfileMenuKey::EXTRA_PHONES` est retiré du sous-menu « Informations personnelles »
  (`ProfileMenuService::SUBMENUS`). Le menu passe directement de « Numéro de téléphone » à « Changer le mot de passe ».
- **Motif** : la demande.
- **Décidé seul** : seul le lien est retiré. Restent en place, sans lien pour y arriver depuis l'app :
  - la clé du menu `extra-phones` ;
  - la liste `auth.phones` ;
  - les routes et les données `user_phones`.
  Les remettre ne demandera que le lien.
- **Portée** : serveur (`Modules/Auth/app/Services/ProfileMenuService.php`). L'app affiche le menu servi.
- **Corollaires** : la liste reste ouverte à l'API et au back-office.
- **Tranché par** : l'humain (demande dans le chat)
