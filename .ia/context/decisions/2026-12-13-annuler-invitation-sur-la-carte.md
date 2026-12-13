# `2026-12-13` — « Annuler l'invitation » directement sur la carte

- **Type** : décision
- **Question posée** : « est-ce que c'est important d'annuler une invitation ? » (réponse : oui, une invitation reste
  valable jusqu'à son expiration et l'invité lirait tout le fil), puis « ok mettre un lien avec une icône annuler sur le
  card directement avec confirmation quand on clique dessus » (humain, chat du 2026-12-13/14).
- **Décision** : sur chaque carte d'« Invitations en attente », l'icône rouge seule (un rond barré d'une croix :
  `xmark.circle` sur iOS, `cancel` sur Android ; « juste l'icône sans le texte », même chat), à droite du contact, son
  libellé « Annuler l'invitation » lu par l'accessibilité ; le toucher demande
  « Annuler cette invitation ? La personne ne pourra plus l'accepter. », puis supprime l'invitation (décision
  2026-12-13-invitations-supprimees) et recharge la liste. Le panneau d'une invitation garde son lien « Annuler
  l'invitation ».
- **Mécanisme** : règle générale — une action de carte servie avec une icône (`ListItem::action(..., icon:)`) s'affiche
  en icône seule (rouge si `destructive`, son libellé pour l'accessibilité), plus en bouton bordé.
- **Portée** : serveur (`ListItem`, `PartnerInvitationsListing`, test) ; app (`ItemActionButtons`, type, test).
  Changement d'app demandé par l'humain.
- **Tranché par** : humain.
