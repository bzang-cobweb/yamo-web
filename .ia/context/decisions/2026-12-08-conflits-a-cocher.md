# `2026-12-08` — « Accepter » : les demandes en conflit se cochent ; seules les cochées sont refusées

Remplace (en partie) : 2026-12-08-conflits-en-cases.md (cases à lire seulement, toutes refusées)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-08 : « helper : les demandes cochées seront refusées ; pouvoir
  cocher ou décocher, par défaut tout cocher ».
- **Ce qui est retenu** :
  - la liste « N demandes en conflit » se coche et se décoche, toutes cochées au départ ; aide : « Les demandes
    sélectionnées seront refusées. » (en, de aussi ; « sélectionnées » plutôt que « cochées », demande du même jour) ;
  - en acceptant, les cochées sont refusées avec « Ces dates sont déjà prises. » ; une décochée reste en attente : elle
    ne peut pas être acceptée tant que celle-ci l'est (le calendrier la montre en conflit), elle pourra l'être si celle-ci
    est annulée ;
  - sans le champ (bouton « Accepter » d'une carte, envoi d'une app plus ancienne), toutes sont refusées, comme avant.
- **Motif** : la demande.
- **Portée** : web seulement (`BookingAcceptForm`, `BookingController::answer`, `BookingService::answer`, traductions).
  L'app envoie la liste cochée telle quelle, vide comprise.
- **Tranché par** : l'humain (demande dans le chat)
