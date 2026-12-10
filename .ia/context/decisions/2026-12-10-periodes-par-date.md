Remplacée (en partie) par : 2026-12-10-periode-aujourd-hui.md

Remplace : 2026-12-10-periode-annulees.md

# `2026-12-10` — Les périodes rangent par date, le statut se filtre

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-10, après la nuit : « à venir et passées traite le temps
  annulées n'a pas de sens à ce niveau selon moi », puis « non laisser tous les statuts dans les filtres ».
- **Décision** :
  - « Mes réservations » : « À venir » · « Passées » ; « Réservations reçues » : « À répondre » · « À venir » ·
    « Passées ». Plus de période « Annulées ».
  - « À venir » et « Passées » rangent par date seulement, quel que soit le statut (une réservation annulée, refusée ou
    expirée est sous la période de ses dates).
  - Le filtre « Statut » propose toujours les six statuts, sous chaque période ; sous « À répondre », pas de filtre de
    statut (toutes en attente).
- **Motif** : un seul critère par niveau : le temps dans les boutons, le statut dans les filtres.
- **Portée** : serveur seulement (`Booking::PERIODS`, `scopeInPeriod`, `BookingFilters::forPeriod` et `statuses` ;
  texte `period_cancelled` retiré).
- **Tranché par** : l'humain.
