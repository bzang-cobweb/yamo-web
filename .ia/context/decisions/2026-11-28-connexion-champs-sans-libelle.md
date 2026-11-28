# `2026-11-28` — Connexion : le sélecteur, l'e-mail et le téléphone sans libellé affiché

- **Type** : décision
- **Question posée** : demande de l'humain dans le chat, le 2026-11-28 : « enlever le label sur les champs email et
  phone », puis « enlever également le label du champ switch » (formulaire de connexion du panneau).
- **Ce qui est retenu** : dans `auth.login`, les champs `email` et `phone` sont servis `label_hidden` ; leur libellé
  (« Adresse e-mail », « Téléphone ») devient l'indication dans le champ (`placeholder`) et reste celui des messages
  d'erreur et des lecteurs d'écran. Le sélecteur « E-mail | Téléphone » (`channel`) est servi `label_hidden` aussi : ses
  options disent ce qu'il choisit.
- **Motif** : la demande ; l'indication évite un champ vide sans repère.
- **Portée** : `Modules/Auth/app/Forms/Concerns/HasIdentifierField.php` (`identifierFields(hideLabels: true)`),
  `LoginForm`. Le formulaire « mot de passe oublié » (`ForgotPasswordForm`) ne change pas.
- **Corollaires** : l'indication dans le champ est un choix de la session, pas de la demande.
- **Tranché par** : l'humain (demande dans le chat) ; l'indication, par la session.
