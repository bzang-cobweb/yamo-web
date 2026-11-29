# `2026-11-29` — Le lien « Identification » dit « non vérifié » quand une pièce attend la validation

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-29 : « si pièce d'identité en attente de validation rajouter
  non vérifié dans le 2e label du lien ».
- **Ce qui est retenu** : la ligne grise du lien `identity` (`ProfileMenuKey::identity`) est « pays · type de pièce ».
  Quand une pièce est envoyée et que le compte n'est pas encore identifié, elle finit par « · non vérifié »
  (`auth::mobile.profile.identityNotVerified` ; en : « not verified », de : « nicht bestätigt »). Une fois identifié,
  rien n'est ajouté.
- **Motif** : la demande, comme « non vérifiée » pour l'e-mail et « non vérifié » pour le numéro.
- **Décidé seul** : le texte au masculin (« non vérifié »), tel qu'écrit dans la demande.
- **Portée** : serveur (`Modules/Auth/app/Enums/ProfileMenuKey.php`, `lang/*/mobile.php`).
- **Corollaires** : aucun changement dans l'app.
- **Tranché par** : l'humain (demande dans le chat)
