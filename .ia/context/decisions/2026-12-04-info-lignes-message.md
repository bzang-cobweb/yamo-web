Remplacée (en partie) par : 2026-12-09-message-lien-offre.md

# `2026-12-04` — « Info » d'un message à l'éditeur : les informations de l'offre

- **Type** : décision
- **Complète** : 2026-11-26-messages-editeur.md, 2026-11-27-detail-sans-zone-fixe.md
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « notification message info n'affiche pas les informations
  sur l'offre ». Présenté : l'app n'affichait des lignes dans « Info » que pour une demande ; une petite modification
  de l'app, des lignes servies pour tout type. Réponse : « Oui : prix, adresse, dispo ».
- **Ce qui est retenu** : la page d'une notification sert `info_lines` (aucune par défaut), des lignes « libellé —
  valeur » que l'app affiche dans « Info » sous l'en-tête quand il n'y a pas de demande. Pour un message à l'éditeur
  (`AddOfferToMessageThread`) : le prix comme sur la fiche (« Loyer », « 60 000 FCFA / jour »), l'adresse comme sur la
  fiche (complète pour son propriétaire ou quand elle est montrée ; masquée, aucune), la date de disponibilité si elle
  est renseignée.
- **Motif** : la demande ; une capacité générique, servie par le serveur (règle serveur-d-abord, accord de l'humain).
- **Portée** : web : `NotificationResource` (`info_lines`), `AddOfferToMessageThread` ; test `OfferMessageApiTest`.
  App : `NotificationDetail.info_lines`, `NotificationDetailScreen` ; test `NotificationDetailScreen.test`. Une app pas
  encore redéployée garde « Info » sans ces lignes.
- **Tranché par** : l'humain.
