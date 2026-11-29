# `2026-11-29` — Changer d'e-mail ou de numéro : chaque sous-titre dit où part le code

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-29, après avoir appris que les deux codes partent l'un après
  l'autre :
  - pour le formulaire du téléphone, « Un code de confirmation sera envoyé par SMS au numéro actuel +23...34 » ;
  - pour le premier code, « Saisir le code de confirmation envoyé par SMS au numéro actuel +23...34 » ;
  - pour le second code, « Saisir le code de confirmation envoyé par SMS au nouveau numéro +xxxx (numéro en clair) » ;
  - « faire la même pour email ».
- **Ce qui est retenu** :
  - **Sous-titre des formulaires** « Adresse e-mail » et « Numéro de téléphone » : où part le premier code, celui du
    titulaire, avec la destination masquée.
    - « Un code de confirmation sera envoyé par SMS au numéro actuel +23 ••• 34 » ;
    - ou « Un code de confirmation sera envoyé à l'adresse e-mail actuelle j•••@… ».
    - La règle est celle de l'envoi lui-même (`EmailChangeService::holderProof`, `PhoneChangeService::holderProof`,
      `Support/ProofNotice`) : le moyen du même type s'il est vérifié, sinon l'autre s'il est vérifié. Sans l'un ni
      l'autre, pas de sous-titre, sauf « Adresse e-mail » sans adresse, qui garde l'aide du champ.
  - **Page du code, premier envoi** (`confirm_email_change`, `confirm_phone_change`) : « Saisir le code de confirmation
    envoyé par SMS au numéro actuel +23 ••• 34 », ou « … à l'adresse e-mail actuelle j•••@… », destination masquée.
  - **Page du code, second envoi** :
    - pour un e-mail (`change_email`), « Saisir le code de confirmation envoyé à la nouvelle adresse e-mail » suivi de
      l'adresse en clair ;
    - pour un numéro (`change_phone`, ou `verify_phone` marqué `new` par `PhoneChangeService`), « Saisir le code de
      confirmation envoyé par SMS au nouveau numéro » suivi du numéro en clair, au format international.
  - **Autres codes** (connexion, « Vérifier » d'un numéro ou d'une adresse) : le texte d'avant.
- **Motif** : la demande. On sait à chaque étape quel moyen reçoit le code. Le nouveau moyen est en clair, puisque la
  personne vient de le saisir.
- **Décidé seul** :
  - quand la preuve passe par l'autre moyen (e-mail non vérifié et numéro vérifié, par exemple), le sous-titre annonce
    ce moyen-là, pour rester vrai ;
  - textes anglais et allemands faits sur le même modèle.
- **Portée** : serveur (`EmailChangeForm`, `PhoneChangeForm`, `CodeForm`, `Support/ProofNotice.php`, `EmailChangeService`,
  `PhoneChangeService`, `lang/*/form.php`). L'app affiche les sous-titres servis, elle ne change pas.
- **Corollaires** : remplace les sous-titres « … sera aussi envoyé … » des décisions 2026-11-29-email-sous-titre-ancienne-adresse
  et 2026-11-29-changement-numero-securise.
- **Tranché par** : l'humain (demande dans le chat)
