# `2026-11-29` — Le lien « Mot de passe » : toujours renseigné, l'ancien toujours demandé

Remplace en partie : 2026-11-27-connexion-sans-mot-de-passe.md (la création d'un mot de passe depuis le profil)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-29 :
  - « lien mot de passe, à cette étape, le mot de passe sera toujours rempli, donc enlever le code qui considère un mot
    de passe non renseigné » ;
  - « renommer [le] lien en Mo[t] de passe ».
- **Ce qui est retenu** :
  - **La ligne grise du lien `password`** vaut toujours « •••••••• » : plus de « Non renseigné ».
  - **Le formulaire `auth.profile.password`** demande toujours l'ancien mot de passe (`current_password`) et un nouveau
    différent de lui. Le cas « compte sans mot de passe, qui en crée un » est retiré, ainsi que ses deux tests.
  - **Le lien** s'appelle « Mot de passe » (en : « Password », de : « Passwort »), au lieu de « Changer le mot de
    passe ».
- **Motif** : un compte connecté a toujours un mot de passe, puisque la connexion en fait choisir un à qui n'en a pas.
- **Portée** : serveur (`ProfileMenuKey::descriptionFor`, `Forms/PasswordForm.php`, `lang/*/mobile.php`).
- **Corollaires** : un compte sans mot de passe, ce qui ne doit plus arriver, ne pourrait pas en créer un depuis le
  profil. Il passerait par « Mot de passe oublié ? » à la connexion.
- **Tranché par** : l'humain (demande dans le chat)
