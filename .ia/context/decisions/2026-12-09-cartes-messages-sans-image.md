# `2026-12-09` — Les cartes de « Messages » n'ont plus d'image

Remplace (en partie) : 2026-12-08-conversations-lecture-et-bascule.md (la carte d'une conversation et son image)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-09, en voyant l'onglet « Messages » au simulateur : « partner
  logo is square but the messages cards images are not that why i don't want a image in cards ».
- **Ce qui est retenu** : une carte de « Messages » (listes `conversations` et `offer.messages`) montre l'autre partie ou
  le sujet, sa ligne grise, le dernier message, la date et les non lues, sans image. `Conversable::conversationCard` ne
  rend plus que `title` et `subtitle` ; les sujets (demande, échange sur une offre, offre, partenaire) ne calculent plus
  de photo ni de logo pour la carte.
- **Motif** : un logo de partenaire est carré, l'image d'une carte ne l'est pas : il était recadré.
- **Portée** : web (modules Conversation, Offer, Partner). App : aucun changement (la carte sans image est déjà prévue).
- **Tranché par** : l'humain
