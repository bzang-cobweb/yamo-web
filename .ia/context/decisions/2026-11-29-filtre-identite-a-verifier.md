# `2026-11-29` — Back-office : le filtre « Identité à vérifier »

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-29 : « ajouter un filtre en backoffice pour voir les
  utilisateurs en attente de vérification d'identité ».
- **Ce qui est retenu** :
  - La liste des utilisateurs (`UserTable`) a un filtre à bascule « Identité à vérifier » (`identity_pending`).
  - Il garde les comptes qui ont envoyé au moins une photo de pièce d'identité (collection
    `IdentityDocumentService::COLLECTION`) et qui ne sont pas encore identifiés (`identified_at` nul).
  - Le filtre « Identifié » (oui, non, tous) reste.
- **Motif** : la demande. L'équipe voit d'un coup les comptes qui attendent sa validation.
- **Portée** : back-office (`Modules/Auth/app/Filament/Resources/UserResource/Tables/UserTable.php`,
  `lang/*/identity.php`, `admin.pending_filter`).
- **Corollaires** : un compte identifié qui ajoute des photos n'y apparaît pas, puisqu'il reste identifié.
- **Tranché par** : l'humain (demande dans le chat)
