# `2026-11-28` — Un numéro ajouté ou changé est enregistré tout de suite, non vérifié ; le code le vérifie

- **Type** : décision
- **Remplace en partie** : 2026-11-27-plusieurs-numeros (le numéro ajouté n'était enregistré, vérifié, qu'à la
  validation du code) ; le changement du numéro principal (`POST me/phone`), qui n'enregistrait rien avant le code
- **Question posée** : contrat `specs/2026-11-28-profil-pages.md`, point 5 (« on ajoute un numéro même s'il n'est pas
  confirmé »).
- **Ce qui est retenu** :
  - `POST me/phones` : le numéro est ajouté aux numéros supplémentaires, `verified_at` nul, puis 202 avec un défi
    `verify_extra_phone` sur ce numéro (celui de « Vérifier » sur sa carte) ; le code juste pose `verified_at` et
    retire le numéro des comptes qui le portaient sans l'avoir vérifié ;
  - `POST me/phone` : le numéro devient le principal, `phone_verified_at` nul (l'ancien principal est perdu ; s'il
    figurait dans les numéros supplémentaires du compte, il en sort), puis 202 avec un défi `verify_phone` ; le code
    juste pose `phone_verified_at` et libère le numéro chez les autres comptes (`PhoneOwnership::release`) ;
  - un numéro porté *vérifié* par un autre compte actif (ou en attente de suppression), comme principal ou comme
    numéro supplémentaire, reste refusé (422 sur `phone`, aucun SMS) ;
  - un numéro porté non vérifié par un autre compte comme numéro supplémentaire : enregistré ici non vérifié ; l'autre
    le garde jusqu'à la preuve par code (décision 2026-11-28-numero-non-verifie).
- **Décidé seul (mode nuit)** :
  - unicité de `users.phone` : un numéro porté comme **principal** par un autre compte qui ne le tient pas (non
    vérifié, ou compte inactif) ne peut pas être enregistré ici avant de lui être retiré, ce qui n'arrive qu'à la
    preuve. Voie retenue, la plus simple et sûre : dans ce seul cas, `POST me/phone` garde l'ancien comportement
    (défi `change_phone`, rien n'est enregistré avant le code, qui enregistre le numéro vérifié et le retire à
    l'autre). Le principal n'apparaît donc changé qu'après le code dans ce cas ;
  - `POST me/phone` refuse désormais aussi un numéro supplémentaire *vérifié* d'un autre compte (avant : seul le
    principal était regardé) ;
  - renvoyer son propre numéro principal : il garde sa valeur et son état, un code part et le vérifie ;
  - les défis `change_phone` et `add_phone` déjà envoyés restent validables (même effet qu'avant) ;
  - une course sur l'index unique à l'enregistrement répond 422 sur `phone`.
- **Motif** : demande du 2026-11-28 : le numéro apparaît dans la liste, non vérifié, avant toute saisie du code.
- **Portée** : module Auth (`PhoneChangeService`, `UserPhoneService`, `PhoneChangeController`,
  `UserPhoneController`), tests `ProfilePagesApiTest`, `UserPhonesApiTest`, `VerificationCodesApiTest`.
- **Corollaires** : un numéro principal changé mais jamais vérifié ne sert pas à la connexion par SMS, et l'ancien est
  perdu ; un compte peut garder un numéro saisi qu'il ne reçoit pas (non vérifié) jusqu'à ce qu'un autre le prouve.
- **Tranché par** : session de nuit
