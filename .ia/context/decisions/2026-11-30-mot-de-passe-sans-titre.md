Remplacée par : 2026-11-30-connexion-en-haut-a-gauche.md

# `2026-11-30` — Les pages du mot de passe et de l'inscription n'ont plus de titre de formulaire

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-30 : « enlever titre sur le formulaire de la page mot de
  passe ».
- **Ce qui est retenu** : ni `auth.session.password` (« Saisissez votre mot de passe ») ni
  `auth.session.new-password` (« Choisissez votre mot de passe ») ni `auth.register` (« Saisissez vos informations »,
  demandé ensuite par l'humain) ne servent de titre de contenu. Les textes sont
  retirés en fr, en et de. La barre du panneau garde son titre : « Se connecter », ou « S'inscrire » pour un nouveau
  compte. Les champs et le bouton restent.
- **Motif** : la demande. La barre du panneau suffit à dire l'étape.
- **Portée** : web (`Modules/Auth/app/Forms/SessionPasswordForm.php`, `SessionNewPasswordForm.php`,
  `RegisterForm.php`, `Modules/Auth/lang/*/form.php`). L'app affiche ce
  que le serveur sert.
- **Corollaires** : aucun autre.
- **Tranché par** : l'humain (demande dans le chat)
