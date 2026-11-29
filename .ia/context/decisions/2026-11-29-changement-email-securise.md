# `2026-11-29` — Changer d'e-mail : le titulaire le prouve d'abord, l'ancienne adresse est prévenue

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-29, a demandé si le code envoyé à la nouvelle adresse suffisait
  pour la sécurité et la confidentialité. Constat : ce code prouve qu'on reçoit la nouvelle adresse, pas qu'on est le
  titulaire du compte. Une session volée suffit donc à prendre le compte, et la victime n'est pas prévenue. Deux mesures
  ont été proposées, et il a répondu « ok fais 1 et 2 ».
- **Ce qui est retenu** (`EmailChangeService`) :
  1. **L'ancienne adresse est prévenue.** Une fois la nouvelle adresse enregistrée, un courriel part vers l'ancienne,
     s'il y en avait une autre (`EmailChangedMail`, dans la langue du compte). Il indique la nouvelle adresse masquée et
     dit « Si ce n'est pas vous, contactez-nous ».
  2. **Le titulaire prouve d'abord qui il est.** Avant le code envoyé à la nouvelle adresse, un premier code
     (`confirm_email_change`) part :
     - vers l'adresse actuelle, si elle est vérifiée ;
     - sinon vers le numéro principal, s'il est vérifié.
     Ce code validé, le défi de la nouvelle adresse est rendu, et l'app le demande à la suite, sur la même page du code.
     Sans adresse ni numéro vérifiés, il n'y a rien à protéger : le code part directement vers la nouvelle adresse.
     L'adresse actuelle non vérifiée, renvoyée telle quelle, reçoit directement le code qui la vérifie.
- **Motif** : un changement d'e-mail donne la main sur le compte. La connexion et « Mot de passe oublié ? » passent par
  l'e-mail.
- **Portée** :
  - serveur : `Modules/Auth/app/Services/EmailChangeService.php`, `VerificationPurpose::CONFIRM_EMAIL_CHANGE`,
    `VerificationController`, `Mail/EmailChangedMail.php`, `lang/*/email.php` ;
  - l'app n'a pas changé : elle enchaîne déjà les codes suivants (`pending`).
- **Corollaires** :
  - Le changement du numéro principal, qui sert aussi à se connecter, n'a pas encore ces protections.
  - Fermer les autres sessions après le changement n'a pas été retenu.
- **Tranché par** : l'humain (accord dans le chat)
