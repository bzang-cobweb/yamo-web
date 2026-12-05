# `2026-12-05` — L'invitation sans compte vérifié dit « Inscrivez-vous ou connectez-vous »

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « que se passe t'il si le numéro de téléphone ou l'email
  existe dans users ? » ; réponse : vérifié, l'invitation lui est rattachée ; non vérifié, le contact reçoit l'e-mail
  ou le SMS « Inscrivez-vous… », trompeur pour qui a déjà un compte ; proposition de dire « Inscrivez-vous ou
  connectez-vous » ; réponse : « oui, change le texte ».
- **Ce qui est retenu** : `invitation.sign_up` et `invitation.sms_sign_up` disent « Inscrivez-vous ou connectez-vous »
  (en : « Sign up or log in », de : « Registrieren Sie sich oder melden Sie sich … an ») ; le reste ne change pas.
- **Motif** : un compte dont l'e-mail ou le téléphone n'est pas vérifié ne peut pas se réinscrire avec ; il doit se
  connecter et vérifier ce contact pour recevoir l'invitation.
- **Portée** : traductions fr/en/de du module Partner, `PartnerInvitationTest`.
