# `2026-11-29` — « Adresse e-mail » : le champ sans libellé affiché

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-29 : « enlever le label sur le champ adresse email dans le
  formulaire adresse email ».
- **Ce qui est retenu** : dans le formulaire `auth.profile.email`, le champ `email` est servi `hideLabel()`, avec son
  libellé (« Adresse e-mail ») en placeholder, comme l'identifiant de la connexion. Le libellé reste servi pour
  l'accessibilité et les erreurs.
- **Motif** : la demande.
- **Portée** : serveur (`Modules/Auth/app/Forms/EmailChangeForm.php`).
- **Corollaires** : aucun changement dans l'app.
- **Tranché par** : l'humain (demande dans le chat)
