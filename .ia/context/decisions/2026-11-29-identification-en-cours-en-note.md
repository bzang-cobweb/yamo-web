# `2026-11-29` — Identification en cours de vérification : le texte en note

Remplace en partie : 2026-11-29-identification-sous-titre.md (l'état « en cours » en sous-titre)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-29 : « lorsque l'identification est en cours de vérification
  déplacer le sous-titre dans le champ note ».
- **Ce qui est retenu** (`IdentityForm`) :
  - **En cours de vérification** (une pièce envoyée, compte pas encore identifié) : « Votre pièce d'identité est en cours
    de vérification par l'équipe. » est servi en note (`notice()`), sans sous-titre.
  - **Les deux autres états** restent en sous-titre, sans note : « Envoyez une pièce d'identité… », « Votre compte est
    identifié depuis le… ».
  - **Clé de langue** : `auth::identity.notice.pending` (ex-`subtitle.pending`), en français, anglais et allemand.
- **Motif** : la demande. La note, en couleur d'avertissement, signale l'attente.
- **Portée** : serveur (`Modules/Auth/app/Forms/IdentityForm.php`, `lang/*/identity.php`).
- **Corollaires** : aucun changement dans l'app.
- **Tranché par** : l'humain (demande dans le chat)
