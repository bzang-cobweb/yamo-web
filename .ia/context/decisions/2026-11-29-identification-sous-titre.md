# `2026-11-29` — « Identification » : sans titre, aligné à gauche, l'état en sous-titre

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-29 : « identification : enlever le titre ; tout aligner à
  gauche ; la note devient le sous-titre comme fait avant ».
- **Ce qui est retenu** (`auth.identity`, `IdentityForm`) :
  - **Pas de titre de contenu** : « S'identifier » (`title()`) est retiré. La barre du haut garde son titre de navigation,
    « Identification ».
  - **Alignement** : à gauche, la valeur par défaut (`titleAlign()` « center » retiré).
  - **Sous-titre** : l'état du compte, qui était la note, passe en sous-titre (`subtitle()`). C'est « Envoyez une pièce
    d'identité… », « … en cours de vérification… » ou « Votre compte est identifié depuis le… ». Il n'y a plus de note.
  - **Clés de langue** : le groupe `auth::identity.notice.*` devient `auth::identity.subtitle.*`, en français, anglais et
    allemand.
- **Motif** : la demande, comme pour « Adresse de résidence » et « Contact d'urgence ».
- **Portée** : serveur (`Modules/Auth/app/Forms/IdentityForm.php`, `lang/*/identity.php`). L'app affiche ce qui est
  servi.
- **Corollaires** : la clé `auth::identity.title` reste dans les fichiers de langue mais n'est plus servie par le
  formulaire.
- **Tranché par** : l'humain (demande dans le chat)
