# `2026-12-13` — Un sous-titre dans la barre d'un panneau ; la date d'expiration d'une invitation reçue

- **Type** : décision
- **Question posée** : « mettre la date d'expiration comme sous titre du panel » (humain, chat du 2026-12-13, sur le
  panneau « Devenir membre » d'une invitation reçue).
- **Décision** :
  - règle générale : un formulaire servi peut donner une ligne grise sous le titre de la barre de son panneau
    (`Form::navigationSubtitle()`, servi `navigation_subtitle`) ; l'app la montre sous le titre, en petit et en gris ;
  - le panneau « Devenir membre » d'une invitation reçue l'utilise : « Expire le 27 déc. 2026 ».
- **Portée** : serveur (`Form`, `FormResource`, `PartnerInvitationAnswerForm`, test) ; app (`BottomSheet`, `FormSheet`,
  type, test). Changement d'app demandé par l'humain.
- **Tranché par** : humain.
