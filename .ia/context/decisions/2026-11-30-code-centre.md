Remplace en partie : 2026-11-30-connexion-en-haut-a-gauche.md (le code aligné à gauche dans le panneau)

# `2026-11-30` — Le code de connexion est centré

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-30 : « centre le contenu du formulaire de la page code ».
- **Ce qui est retenu** : à la connexion et à l'inscription, le formulaire du code centre son titre, son sous-titre et
  ses liens (`CodeForm::titleAlign` à `center`). Il reste en haut du panneau, avec sa barre « Se connecter ou
  s'inscrire » ou « Se connecter ». Dans les modales du profil, le code reste à gauche (décision
  2026-11-29-code-retour-et-alignement).
- **Motif** : la demande.
- **Portée** : web (`Modules/Auth/app/Forms/CodeForm.php`).
- **Corollaires** : les mots de passe et l'inscription restent à gauche.
- **Tranché par** : l'humain (demande dans le chat)
