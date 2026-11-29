# `2026-11-29` — « Valider l'identité » au back-office : une confirmation, la date est maintenant

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-29 : « quand on valide l'identité en backoffice pas besoin
  d'afficher le formulaire de date, mettre la date now par défaut ».
- **Ce qui est retenu** : l'action « Valider l'identité » (`EditUser::validateIdentityAction`) ne montre plus de champ de
  date. Elle demande une confirmation, puis enregistre `identified_at` à maintenant.
- **Motif** : la demande. La date choisie à la main était presque toujours « maintenant ».
- **Portée** : back-office (`Modules/Auth/app/Filament/Resources/UserResource/Pages/EditUser.php`).
- **Corollaires** : une date d'identification passée ne se saisit plus depuis cette action.
- **Tranché par** : l'humain (demande dans le chat)
