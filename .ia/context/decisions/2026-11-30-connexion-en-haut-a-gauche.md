Remplace : 2026-11-30-mot-de-passe-sans-titre.md
Remplace en partie : 2026-11-28-app-connexion-centree.md (le centrage des étapes après la connexion),
2026-11-29-code-retour-et-alignement.md (le code centré à la connexion)

# `2026-11-30` — Après la connexion, les étapes du panneau sont en haut et à gauche, avec leur titre

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-30, pour la page du nouveau mot de passe : « enlever
  l'alignement vertical du contenu, remettre le titre du formulaire, le contenu du formulaire aligné à gauche », puis :
  « faire la même chose pour la page du formulaire saisissez vos informations et sur la page du formulaire du code et
  sur la page mot de passe pour une personne qui a déjà un compte ».
- **Ce qui est retenu** :
  - Le code, le mot de passe d'un compte existant, le nouveau mot de passe et l'inscription s'affichent en haut du
    panneau, plus centrés verticalement (`AuthHeader.top`).
  - Leur titre de contenu revient : « Confirmez qu'il s'agit bien de vous », « Saisissez votre mot de passe »,
    « Choisissez votre mot de passe », « Saisissez vos informations », en fr, en et de.
  - Titre, sous-titre et liens sont alignés à gauche : ces formulaires gardent l'alignement par défaut (`start`). Le
    code est à gauche partout, dans le panneau comme dans le profil.
  - La connexion et « Bon retour » restent centrées, avec le logo.
- **Motif** : la demande.
- **Portée** : web (`Modules/Auth/app/Forms/CodeForm.php`, `SessionPasswordForm.php`, `SessionNewPasswordForm.php`,
  `RegisterForm.php`, `Modules/Auth/lang/*/form.php`) ; app (`AuthFlow.tsx`, `AuthSheet.tsx`, et un identifiant de test
  sur le contenu de `FixedFooterLayout`).
- **Corollaires** : la barre du panneau garde ses titres (« Se connecter ou s'inscrire », « Se connecter »,
  « S'inscrire ») et sa flèche de retour.
- **Tranché par** : l'humain (demande dans le chat)
