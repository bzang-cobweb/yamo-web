# `2026-12-13` — Les invitations : une icône d'envoi et une icône de réception, plus une enveloppe

- **Type** : décision
- **Question posée** : « lien invitations reçues et en attente l'icône enveloppe pas très correcte car on peut aussi être
  invité par téléphone non ? » (humain, chat du 2026-12-13).
- **Décision** : les liens « Invitations reçues » (sous la recherche de « Mes partenaires ») et « Invitations en
  attente » (sous la recherche de « Membres »), et chaque ligne d'« Invitations reçues », n'ont plus d'enveloppe : les
  invitations envoyées (« Invitations en attente ») ont un minuteur (`timer` sur iOS et sur Android) : « une icône qui
  montre l'attente et que ça va expirer », après un avion en papier puis un sablier ; les
  reçues la boîte de réception avec une flèche (`tray.and.arrow.down`, `move_to_inbox`) — « plutôt icône envoyée et
  reçue », même chat, après une silhouette avec un « + » essayée d'abord.
- **Portée** : serveur — `MyPartnerListing`, `PartnerMembersListing`, `ReceivedInvitationsMenu`, test. Aucun changement
  d'app (l'icône est servie).
- **Tranché par** : humain.
