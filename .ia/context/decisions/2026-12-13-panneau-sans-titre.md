# `2026-12-13` — Panneau d'un membre sans titre ; un panneau sans titre n'a pas de bordure

- **Type** : décision
- **Question posée** : « panel enlever le titre / si un panel n'a pas le titre, enlever la bordure » (humain, chat du
  2026-12-13, sur le panneau d'un membre d'un partenaire).
- **Décision** :
  - le panneau d'un membre (`partner.member`) n'a plus de titre dans sa barre : son nom est déjà sous sa photo. Le titre
    venait du libellé de l'action de la carte (`tap`), désormais vide, et du formulaire (`title`), vide aussi ;
  - règle générale de l'app : un panneau (`BottomSheet`) sans titre n'a pas de bordure sous sa barre ; la croix reste.
- **Portée** : serveur (`PartnerMembersListing`, `PartnerMemberForm::title`, test) ; app (`BottomSheet`, test). Changement d'app demandé par
  l'humain.
- **Tranché par** : humain.
