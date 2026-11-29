# `2026-11-29` — Le mot de passe d'un compte existant sans libellé affiché

- **Type** : décision
- **Question posée** : demande de l'humain dans le chat, le 2026-11-29 : « enlever le label du champ mot de passe quand
  un ancien utilisateur saisi son mot de passe ».
- **Ce qui est retenu** : dans `auth.session.password` (étape du mot de passe d'un compte qui en a un), le champ
  `password` est servi `hideLabel()`, avec son libellé en placeholder, comme l'e-mail et le téléphone de la connexion.
- **Motif** : la demande ; la même présentation que l'identifiant du panneau.
- **Portée** : serveur (`Modules/Auth/app/Forms/SessionPasswordForm.php`). Le formulaire du nouveau mot de passe
  (`auth.session.new-password`) et l'inscription gardent leurs libellés. Le libellé reste servi pour l'accessibilité et
  les erreurs.
- **Corollaires** : aucun changement dans l'app.
- **Tranché par** : l'humain (demande dans le chat)
