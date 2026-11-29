# `2026-11-29` — Changer de numéro principal : le titulaire le prouve d'abord ; notes « pas encore vérifié »

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-29 :
  - « formulaire changer téléphone sous-titre "Un code de confirmation sera aussi envoyé par SMS au +23...34" » ;
  - « si le téléphone actuel n'est pas vérifié mettre dans la note du formulaire "Ce numéro n'est pas encore vérifié" » ;
  - « dans le formulaire email si l'email actuel n'est pas vérifié mettre dans la note du formulaire "Cette adresse
    -email n'est pas encore vérifiée" ».
- **Ce qui est retenu** :
  - **Changement du numéro principal** (`PhoneChangeService`, `VerificationPurpose::CONFIRM_PHONE_CHANGE`), comme pour
    l'e-mail (décision 2026-11-29-changement-email-securise) :
    - un premier code part par SMS au numéro actuel s'il est vérifié, sinon à l'adresse e-mail vérifiée ;
    - ce code validé, le changement se fait comme avant : le numéro est enregistré non vérifié, puis un code part vers
      lui ;
    - rien n'est enregistré avant le premier code ;
    - sans numéro ni e-mail vérifiés, ou en renvoyant son propre numéro, cette étape est sautée.
  - **Formulaire « Numéro de téléphone »** :
    - le numéro actuel vérifié donne le sous-titre « Un code de confirmation sera aussi envoyé par SMS au » suivi du
      numéro masqué ;
    - un numéro non vérifié donne la note « Ce numéro n'est pas encore vérifié. », sans sous-titre.
  - **Formulaire « Adresse e-mail »** :
    - une adresse non vérifiée donne la note « Cette adresse e-mail n'est pas encore vérifiée. », sans sous-titre ;
    - le sous-titre d'une adresse vérifiée, et celui d'un compte sans adresse, ne changent pas.
- **Motif** :
  - la demande ;
  - le sous-titre du téléphone annonce un code au numéro actuel, ce qui suppose que ce code existe ;
  - le changement du numéro principal donne aussi la main sur le compte, puisqu'il sert à se connecter.
- **Décidé seul** :
  - **Un numéro ou une adresse actuels non vérifiés ne reçoivent pas le premier code.** Une adresse mal saisie ne
    pourrait sinon plus jamais être corrigée. La preuve passe alors par l'autre moyen vérifié, et le formulaire n'a pas
    de sous-titre « aussi envoyé », seulement la note.
  - L'ancien numéro n'est pas prévenu par SMS après le changement. L'e-mail, lui, prévient l'ancienne adresse.
- **Portée** : serveur (`PhoneChangeService`, `VerificationController`, `PhoneChangeForm`, `EmailChangeForm`,
  `lang/*/form.php`). L'app affiche déjà les notes (`notice`) et enchaîne les codes.
- **Corollaires** : « Rendre principal », depuis un numéro supplémentaire, ne demande pas cette preuve.
- **Tranché par** : l'humain (demande dans le chat)
