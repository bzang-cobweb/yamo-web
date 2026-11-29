# `2026-11-28` — « Numéros de téléphone » : ajouter par le menu du haut, vérifier et supprimer par un code

Remplacée en partie par : 2026-11-29-bouton-numero-principal.md

- **Type** : décision
- **Remplace en partie** : 2026-11-27-plusieurs-numeros (bouton du bas, retrait direct depuis la liste)
- **Question posée** : contrat `specs/2026-11-28-panneau-et-profil.md`, section « API », point 6.
- **Ce qui est retenu** :
  - liste `auth.phones` : plus de `footer` ; `header_actions` : « Ajouter un numéro » → `auth.profile.phones.create` ;
  - carte du principal : « Changer » → `auth.profile.phone` ; non vérifié, « Vérifier » = `submission`
    `POST me/phone/verify` (202 défi) ;
  - carte d'un numéro supplémentaire : « Rendre principal » inchangé ; non vérifié, « Vérifier » = `submission`
    `POST me/phones/{userPhone}/verify` (nouveau, défi `verify_extra_phone`, SMS au numéro ; le code le marque vérifié
    et le retire des comptes qui le portaient sans l'avoir vérifié) ; « Supprimer » (style et `submission`
    `destructive`) = `POST me/phones/{userPhone}/deletion` (nouveau, défi `remove_phone`, SMS au numéro ; le code le
    retire) ; plus de `delete` (« Retirer ») sur la carte ;
  - les deux routes : garde `UserPhonePolicy` (404 pour le numéro d'un autre compte), `throttle:auth-codes` ; le
    défi garde l'identifiant du numéro ; retiré ou changé entre-temps : 422 sur `code`.
- **Décidé seul (mode nuit)** :
  - « Supprimer » ne demande pas de confirmation (le code en tient lieu) ;
  - la route `DELETE me/phones/{userPhone}` (retrait direct) reste pour les versions de l'app d'avant ce contrat ;
    la liste ne la propose plus ;
  - un numéro supplémentaire prouvé entre-temps par un autre compte qui le tient : sa vérification est refusée sur
    `code` (comme l'ajout) ; déjà vérifié : 422 sur `phone`.
- **Motif** : demande du 2026-11-28 (« envoie automatiquement le code à ce numéro »).
- **Portée** : module Auth (`UserPhoneListing`, `UserPhoneController`, `UserPhoneService`, `VerificationController`,
  `VerificationPurpose`, routes `me.phones.verify` et `me.phones.deletion`, `lang/*/phones.php`), test
  `UserPhonesApiTest`.
- **Corollaires** : un numéro supplémentaire qu'on ne reçoit plus ne peut plus être supprimé depuis la liste (le code
  part à ce numéro) ; il reste remplaçable comme principal ou retirable par le back-office.
- **Tranché par** : session de nuit
