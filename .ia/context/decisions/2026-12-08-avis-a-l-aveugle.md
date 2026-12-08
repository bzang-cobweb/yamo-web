# `2026-12-08` — Page d'une demande : l'avis de l'autre se lit après avoir donné le sien (à l'aveugle)

Complète : 2026-12-08-avis-de-l-autre-partie.md

- **Type** : décision
- **Question posée** : Claude a signalé l'usage des plateformes de location (chacun lit l'avis de l'autre une fois le sien
  donné) ; l'humain, dans le chat, le 2026-12-08 : « oui je le souhaite. mais ne pas masquer avis du membre tant qu'il
  n'a pas encore donné son avis car c'est on y met le lien qui ouvre le formulaire pour inviter le membre à donner son
  avis ».
- **Ce qui est retenu** : sur `booking.{id}`, le bloc de l'avis de l'autre :
  - pas encore donné : chez le propriétaire, « Avis du membre » et « Inviter à donner un avis » s'il peut l'être
    (inchangé) ; chez le membre, pas de bloc ;
  - donné, alors que le lecteur peut encore donner le sien sans l'avoir fait : « Avis du membre » / « Avis du
    propriétaire » et « Déjà donné : il s'affichera quand vous aurez donné le vôtre. », sans la note ni le texte ;
  - donné, et le lecteur a donné le sien, ou ne peut plus (délai passé, hors période) : la note et le texte.
- **Pas couvert ici** : la note du membre lui arrive par la notification « … vous a donné la note de 4,5/5 », sa note de
  voyageur se lit sur sa page, et l'avis du membre est public sur la fiche dès qu'il est donné. À l'aveugle ailleurs :
  à trancher.
- **Motif** : la demande ; chacun donne son avis sans réagir à celui de l'autre.
- **Portée** : web seulement (`BookingSpaceMenu::otherReview`, traductions fr/en/de). Rien dans l'app.
- **Tranché par** : l'humain
