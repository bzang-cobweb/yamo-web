Remplace en partie : 2026-11-30-connexion-en-haut-a-gauche.md (le mot de passe d'un compte aligné à gauche, son titre)

# `2026-11-30` — Le mot de passe d'un compte existant : « Entrez votre mot de passe », centré

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-30 : « remplacer saisissez votre mot de passe par Entrez
  votre mot de passe et centrer le contenu du formulaire pour la page mot de passe d'un utilisateur déjà inscrit ».
- **Ce qui est retenu** : le titre de `auth.session.password` devient « Entrez votre mot de passe » (fr ; en et de
  inchangés : « Enter your password », « Geben Sie Ihr Passwort ein »). Titre et liens sont centrés
  (`titleAlign` à `center`). La page reste en haut du panneau.
- **Motif** : la demande. « mote » lu comme une faute de frappe pour « mot ».
- **Portée** : web (`Modules/Auth/app/Forms/SessionPasswordForm.php`, `Modules/Auth/lang/fr/form.php`).
- **Corollaires** : le nouveau mot de passe et l'inscription restent à gauche.
- **Tranché par** : l'humain (demande dans le chat)
