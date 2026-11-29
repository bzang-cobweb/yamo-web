# `2026-11-29` — « Application » : le rôle donné aux nouveaux comptes

Remplace en partie : 2026-11-18-role-membre.md (le rôle donné à l'inscription n'est plus toujours « member »)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-29 : « ajouter dans application sous utilisateur un sélecteur
  de rôles. assigner ce rôle automatiquement aux nouveaux utilisateurs lors de la création de compte ».
- **Ce qui est retenu** :
  - **Réglage** : la page « Application », onglet « Utilisateurs », a un sélecteur « Rôle des nouveaux comptes ». Il est
    enregistré dans `settings.default_role_id` (nouvelle colonne facultative, clé étrangère vers `roles`, vidée si le
    rôle est supprimé ; migration `2026_12_08_100000_add_default_role_to_settings`).
  - **Inscription** : un compte créé depuis l'app reçoit ce rôle (`Setting::defaultRole()`, dans `RegisterService`).
    Sans réglage, il reçoit « member », comme avant.
- **Motif** : la demande.
- **Décidé seul** (sécurité) :
  - **Rôles exclus** : le super administrateur et tout rôle qui ouvre le back-office (permission `admin.access`) ne sont
    pas proposés (`Setting::assignableRoles()`). Sinon, n'importe qui obtiendrait ces accès en créant un compte depuis
    l'app.
  - **Garde au moment de l'inscription** : même posé autrement que par la page, un tel rôle n'est jamais donné ;
    « member » est donné à la place.
- **Portée** :
  - réglage : `app/Models/Setting.php`, `app/Filament/Resources/SettingResource.php`, `lang/*/settings.php` ;
  - inscription : `Modules/Auth/app/Services/RegisterService.php` ;
  - la migration.
- **Corollaires** :
  - Les comptes créés au back-office ou en ligne de commande ne sont pas concernés.
  - Les comptes existants gardent leurs rôles.
- **Tranché par** : l'humain (demande dans le chat)
