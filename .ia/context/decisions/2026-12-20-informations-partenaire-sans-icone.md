# `2026-12-20` — Page « Informations » d'un partenaire : ses liens sans icône

- **Type** : décision
- **Question posée** : « page informations partenaire tous liens n'ont pas d'icône » (humain, chat du 2026-12-20), la page
  « Informations » d'une annonce, sans icônes, à l'écran.
- **Décision** : les liens de la page « Informations » d'un partenaire (« Présentation », « Contact », « Logo ») n'ont plus
  d'icône, comme ceux de la page « Informations » d'une annonce.
- **Motif** : la demande ; les deux pages se ressemblent.
- **Portée** : serveur seulement — `PartnerSpaceMenu::information`, `PartnerSpaceApiTest`.
- **Tranché par** : humain.
- **Puis** : « logo 2ème ligne non renseigné si vide » : sans logo, la deuxième ligne de « Logo » dit « Non renseigné »
  (« Not provided », « Nicht angegeben ») au lieu de « Aucun logo » ; avec un logo, rien (il se voit en haut de la page).
