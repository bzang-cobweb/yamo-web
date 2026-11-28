# `2026-11-28` — « Mes données » : un code d'abord

- **Type** : décision
- **Remplace en partie** : 2026-11-27-confidentialite (envoi immédiat de « Mes données »)
- **Question posée** : contrat `specs/2026-11-28-panneau-et-profil.md`, section « API », point 5
  (`auth.profile.privacy.data`).
- **Ce qui est retenu** :
  - `POST me/personal-data` répond 202 avec un défi (objet `personal_data`, `VerificationPurpose::PERSONAL_DATA`) ;
    la validation du code par `POST /auth/codes/verify` envoie les données et rend l'utilisateur ; seul le compte
    lui-même valide le code ;
  - sans adresse e-mail vérifiée : 422 sur `email`, aucun code.
- **Écart au contrat (décidé seul, mode nuit)** : le contrat dit « vers l'e-mail s'il est vérifié, sinon le
  téléphone ». Les données ne partent qu'à une adresse vérifiée (décision 2026-11-27-confidentialite) : sans elle,
  rien ne peut être envoyé, donc le code part toujours à l'adresse vérifiée et la branche « téléphone » n'existe
  pas. Si l'adresse n'est plus vérifiée à la validation du code : 422 sur `code`.
- **Motif** : confirmer la demande par qui tient l'adresse.
- **Portée** : module Auth (`PersonalDataService`, `PersonalDataController`, `VerificationController`,
  `VerificationPurpose`, `lang/*/privacy.php`), test `PrivacyApiTest`.
- **Corollaires** : la limite de trois demandes par heure porte sur l'envoi du code.
- **Tranché par** : session de nuit
