# `2026-11-29` — Après l'envoi, les formulaires d'« Informations personnelles » reviennent au sous-menu

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-29 : « quand je ferme le formulaire d'identification je reviens
  sur la page de profil principal et non sur la page informations personnelles ». La croix revenait bien au sous-menu ;
  c'était l'envoi (suite `profile`) qui ramenait au profil principal. Il a répondu « Oui, tous » à la proposition de
  passer tous ces formulaires en `back`.
- **Ce qui est retenu** : la suite de l'envoi passe de `SuccessAction::PROFILE` à `SuccessAction::BACK` pour « Mes
  informations », « Nom d'utilisateur », « Adresse e-mail », « Mot de passe », « Adresse de résidence », « Contact
  d'urgence » et « Identification ». « Numéro de téléphone » l'avait déjà. Après l'envoi, la modale se ferme sur
  « Informations personnelles », avec le message de confirmation.
- **Motif** : la demande. On revient là d'où le formulaire a été ouvert.
- **Portée** : serveur (`Modules/Auth/app/Forms/*Form.php`). L'app suit la suite servie.
- **Corollaires** : « Notifications » et « Préférences », ouverts depuis le profil principal, gardent `profile`.
- **Tranché par** : l'humain (accord dans le chat)
