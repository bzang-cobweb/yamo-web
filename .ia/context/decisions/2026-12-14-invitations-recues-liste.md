# `2026-12-14` — « Invitations reçues » : une liste, avec une recherche

Remplace (en partie) : 2026-12-05-invitations-en-attente-liste.md (le sous-menu des invitations reçues)

- **Type** : décision
- **Question posée** : « invitations reçues faire une liste avec recherche » (humain, chat du 2026-12-14).
- **Décision** : le lien « Invitations reçues » de « Mes partenaires » ouvre une liste servie
  (`partner.invitations.received`) :
  - une recherche « Rechercher un partenaire », sur le nom du partenaire ;
  - en tête leur nombre, « 1 invitation reçue », recherche comprise ; sans invitation, « Aucune invitation reçue. » ;
  - une carte par invitation, la plus ancienne d'abord : le logo du partenaire à gauche, son nom, « Invitée par … »,
    « Expire le … » ;
  - toucher la carte ouvre le panneau « Devenir membre » (décision 2026-12-13-invitation-recue-formulaire) ; envoyé, la
    liste se recharge.
  Le sous-menu `invitations.received` et `invitations.{id}` restent pour les liens déjà envoyés.
- **Mécanisme** : règle générale — le toucher d'une carte peut ouvrir son formulaire en panneau (`ListItem::tap(...,
  opensIn: 'sheet')`), comme un bouton de carte ; l'écran des listes ouvre ce panneau.
- **Portée** : serveur (`ReceivedInvitationsListing`, `ListItem::tap`, `MyPartnerListing`, fournisseur, texte
  `invitation.received_search` fr/en/de, test) ; app (`ProfileListScreen`). Changement d'app demandé par l'humain.
- **Tranché par** : humain.
