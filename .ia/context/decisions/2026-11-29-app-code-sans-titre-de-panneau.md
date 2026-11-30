Remplacée par : 2026-11-30-code-garde-le-titre-de-connexion.md

# `2026-11-29` — Le panneau de connexion n'a plus de titre à l'étape du code

Remplace en partie : 2026-11-28-app-code-connexion.md (le titre « Code de confirmation » du panneau)

- **Type** : décision
- **Question posée** : demande de l'humain dans le chat, le 2026-11-29 : « enlever le titre code de confirmation sur le
  panel ».
- **Ce qui est retenu** : le formulaire `auth.code` ne sert plus de titre de panneau (`navigation_title` nul,
  `CodeForm::navigationTitle` retiré). À l'étape du code, le panneau n'a que la flèche de retour.
- **Motif** : la demande.
- **Portée** : serveur (`Modules/Auth/app/Forms/CodeForm.php`). L'app n'a pas changé de comportement : elle affiche le
  titre servi. La page « Code de confirmation » du profil garde son titre, qui vient des textes de l'app
  (`auth.confirmationCode`), pas du formulaire.
- **Corollaires** : remettre un titre se fait dans la ressource seule, sans toucher à l'app.
- **Tranché par** : l'humain (demande dans le chat)
