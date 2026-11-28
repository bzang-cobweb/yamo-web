Remplacée en partie par : 2026-11-28-profil-pages.md (`auth.profile.phone` sans sous-titre ; `auth.profile.delete-account` : l'avertissement en note)

# `2026-11-28` — Formulaires du profil simplifiés : sans titre, « Confirmer », valeur actuelle en sous-titre

- **Type** : décision
- **Remplace en partie** : 2026-11-27-verifier-email-telephone (lien « Vérifier mon adresse » et « Renvoyer le code »
  sous les formulaires de changement : retirés)
- **Question posée** : contrat `specs/2026-11-28-panneau-et-profil.md`, section « API », point 5.
- **Ce qui est retenu** :
  - `auth.profile.email` : sans titre ; sous-titre : l'e-mail vérifié masqué, ou « Cette adresse e-mail n'est pas
    encore vérifiée. », ou rien sans e-mail ; un seul champ `email` (prérempli par l'adresse non vérifiée, sinon vide),
    aide « Un e-mail vous sera envoyé à cette adresse. » ; bouton « Confirmer » ; plus de `current_email` ni de lien ;
  - `POST me/email` avec l'adresse actuelle non vérifiée (sans casse) : 202, défi `verify_email` (code vers elle, qui
    la vérifie) ; déjà vérifiée : 422 sur `email` (« Déjà vérifié. ») ;
  - `auth.profile.phone` : sans titre, le numéro actuel masqué en sous-titre, plus de `current_phone` ni de lien,
    bouton « Confirmer » ; `auth.profile.phones.create` : « Confirmer » ;
  - `auth.profile.password` : sans titre (création comme changement), « Confirmer » ;
  - `auth.profile.delete-account` : sans titre, `notice` « Supprimer mon compte », l'avertissement reste le
    sous-titre.
- **Décidé seul (mode nuit)** :
  - le lien « Renvoyer le code » de `auth.profile.phone` disparaît aussi : « Vérifier » est sur la carte du numéro
    (décision 2026-11-28-numeros-depuis-les-cartes) ;
  - les formulaires `auth.profile.email.verify` et `auth.profile.phone.verify` restent servis (anciennes versions de
    l'app), plus aucun lien n'y mène.
- **Motif** : demande du 2026-11-28 (profil).
- **Portée** : module Auth (`EmailChangeForm`, `EmailChangeController`, `PhoneChangeForm`, `UserPhoneForm`,
  `PasswordForm`, `DeleteAccountForm`, `lang/*/form.php`), tests `ContactVerificationApiTest`,
  `VerificationCodesApiTest`, `ProfileFormsApiTest`, `AccountDeletionApiTest`.
- **Corollaires** : une app d'avant ce contrat n'affiche plus de titre sur ces formulaires.
- **Tranché par** : session de nuit
